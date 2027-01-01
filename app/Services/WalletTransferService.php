<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use App\Models\WalletTransaction;
use App\Notifications\TransactionNotification;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class WalletTransferService
{
    public function __construct(
        private readonly FinancialEventProcessor $financialEventProcessor,
        private readonly JournalPostingService $journalPostingService
    ) {
    }

    public function transfer(
        User $sender,
        User $recipient,
        string $amount,
        string $idempotencyKey
    ): WalletTransfer {
        $amountInKobo = $this->toMinorUnits($amount);

        if ($amountInKobo < 100) {
            throw new RuntimeException('Minimum transfer amount is ₦1.00.');
        }

        if ($amountInKobo > 100000000) {
            throw new RuntimeException('Maximum transfer amount is ₦1,000,000.00.');
        }

        if ($sender->id === $recipient->id) {
            throw new RuntimeException('You cannot transfer money to yourself.');
        }

        if (
            !in_array($sender->role, ['customer', 'agent'], true) ||
            !in_array($recipient->role, ['customer', 'agent'], true)
        ) {
            throw new RuntimeException('Only customers and agents can transfer money.');
        }

        $shouldNotify = false;

        try {
            $completedTransfer = DB::transaction(function () use (
                &$shouldNotify,
                $sender,
                $recipient,
                $amountInKobo,
                $idempotencyKey
            ) {
                $shouldNotify = false;

                $existing = WalletTransfer::where(
                    'idempotency_key',
                    $idempotencyKey
                )->first();

                if ($existing) {
                    $resolved = $this->resolveExistingTransfer(
                        $existing,
                        $sender,
                        $recipient,
                        $amountInKobo
                    );

                    $this->postTransferJournal($resolved);

                    return $resolved;
                }

                $wallets = Wallet::whereIn('user_id', [
                    $sender->id,
                    $recipient->id,
                ])
                    ->orderBy('user_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('user_id');

                $senderWallet = $wallets->get($sender->id);
                $recipientWallet = $wallets->get($recipient->id);

                if (!$senderWallet || !$recipientWallet) {
                    throw new RuntimeException('One of the wallets could not be found.');
                }

                if (
                    $senderWallet->status !== 'active' ||
                    $recipientWallet->status !== 'active'
                ) {
                    throw new RuntimeException('Both wallets must be active to transfer money.');
                }

                $senderBalance = $this->toMinorUnits(
                    (string) $senderWallet->balance
                );

                $recipientBalance = $this->toMinorUnits(
                    (string) $recipientWallet->balance
                );

                if ($senderBalance < $amountInKobo) {
                    throw new RuntimeException('Insufficient wallet balance.');
                }

                $senderAfter = $senderBalance - $amountInKobo;
                $recipientAfter = $recipientBalance + $amountInKobo;

                $reference = 'TRF-' . now()->format('YmdHis') . '-' .
                    strtoupper(Str::random(8));

                $transfer = WalletTransfer::create([
                    'reference' => $reference,
                    'idempotency_key' => $idempotencyKey,
                    'sender_user_id' => $sender->id,
                    'recipient_user_id' => $recipient->id,
                    'sender_wallet_id' => $senderWallet->id,
                    'recipient_wallet_id' => $recipientWallet->id,
                    'amount' => $this->toMoney($amountInKobo),
                    'status' => 'processing',
                    'description' => 'Wallet-to-wallet transfer',
                ]);

                $senderWallet->balance = $this->toMoney($senderAfter);
                $recipientWallet->balance = $this->toMoney($recipientAfter);

                $senderWallet->save();
                $recipientWallet->save();

                WalletTransaction::create([
                    'wallet_id' => $senderWallet->id,
                    'user_id' => $sender->id,
                    'reference' => $reference . '-DEBIT',
                    'type' => 'debit',
                    'category' => 'wallet_transfer',
                    'amount' => $this->toMoney($amountInKobo),
                    'balance_before' => $this->toMoney($senderBalance),
                    'balance_after' => $this->toMoney($senderAfter),
                    'status' => 'successful',
                    'description' => 'Transfer to ' . $recipient->name,
                    'external_reference' => $reference . '-DEBIT',
                ]);

                WalletTransaction::create([
                    'wallet_id' => $recipientWallet->id,
                    'user_id' => $recipient->id,
                    'reference' => $reference . '-CREDIT',
                    'type' => 'credit',
                    'category' => 'wallet_transfer',
                    'amount' => $this->toMoney($amountInKobo),
                    'balance_before' => $this->toMoney($recipientBalance),
                    'balance_after' => $this->toMoney($recipientAfter),
                    'status' => 'successful',
                    'description' => 'Transfer from ' . $sender->name,
                    'external_reference' => $reference . '-CREDIT',
                ]);

                $transfer->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                $this->postTransferJournal($transfer->fresh());

                $shouldNotify = true;

                return $transfer->fresh([
                    'sender',
                    'recipient',
                    'senderWallet',
                    'recipientWallet',
                ]);
            }, 5);

            if ($shouldNotify) {
                $amountText = '₦' . number_format(
                    (float) $completedTransfer->amount, 2
                );

                if ($completedTransfer->sender) {
                    try {
                        $completedTransfer->sender->notify(
                            new TransactionNotification(
                                'Wallet transfer successful',
                                'You transferred ' . $amountText . ' to ' .
                                    $completedTransfer->recipient?->name . '.',
                                'success'
                            )
                        );
                    } catch (\Throwable $notificationException) {
                        Log::warning(
                            'Wallet transfer sender notification could not be delivered.',
                            [
                                'transfer_id' => $completedTransfer->id,
                                'user_id' => $completedTransfer->sender_user_id,
                                'exception' => $notificationException->getMessage(),
                            ]
                        );
                    }
                }

                if ($completedTransfer->recipient) {
                    try {
                        $completedTransfer->recipient->notify(
                            new TransactionNotification(
                                'Wallet transfer received',
                                'You received ' . $amountText . ' from ' .
                                    $completedTransfer->sender?->name . '.',
                                'success'
                            )
                        );
                    } catch (\Throwable $notificationException) {
                        Log::warning(
                            'Wallet transfer recipient notification could not be delivered.',
                            [
                                'transfer_id' => $completedTransfer->id,
                                'user_id' => $completedTransfer->recipient_user_id,
                                'exception' => $notificationException->getMessage(),
                            ]
                        );
                    }
                }
            }

            return $completedTransfer;
        } catch (QueryException $exception) {
            $existing = WalletTransfer::where(
                'idempotency_key',
                $idempotencyKey
            )->first();

            if ($existing) {
                return DB::transaction(function () use (
                    $existing,
                    $sender,
                    $recipient,
                    $amountInKobo
                ) {
                    $lockedTransfer = WalletTransfer::query()
                        ->whereKey($existing->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $resolved = $this->resolveExistingTransfer(
                        $lockedTransfer,
                        $sender,
                        $recipient,
                        $amountInKobo
                    );

                    $this->postTransferJournal($resolved);

                    return $resolved;
                }, 3);
            }

            throw $exception;
        }
    }

    /**
     * Post the liability movement for a completed wallet transfer.
     */
    private function postTransferJournal(WalletTransfer $transfer): void
    {
        if ($transfer->status !== 'completed') {
            throw new RuntimeException(
                'Only completed wallet transfers can be posted to the ledger.'
            );
        }

        $sender = $transfer->sender;
        $recipient = $transfer->recipient;

        if (
            !$sender ||
            !$recipient ||
            !in_array($sender->role, ['customer', 'agent'], true) ||
            !in_array($recipient->role, ['customer', 'agent'], true)
        ) {
            throw new RuntimeException(
                'The transfer sender or recipient has an invalid wallet role.'
            );
        }

        $amountKobo = $this->toMinorUnits((string) $transfer->amount);

        if ($amountKobo < 1) {
            throw new RuntimeException('The transfer amount is invalid.');
        }

        $amount = $this->toMoney($amountKobo);

        $debitTransaction = WalletTransaction::query()
            ->where('reference', $transfer->reference . '-DEBIT')
            ->lockForUpdate()
            ->first();

        $creditTransaction = WalletTransaction::query()
            ->where('reference', $transfer->reference . '-CREDIT')
            ->lockForUpdate()
            ->first();

        if (!$debitTransaction || !$creditTransaction) {
            throw new RuntimeException(
                'The transfer is missing its matching wallet transaction records.'
            );
        }

        if (
            $debitTransaction->type !== 'debit' ||
            $creditTransaction->type !== 'credit' ||
            $debitTransaction->category !== 'wallet_transfer' ||
            $creditTransaction->category !== 'wallet_transfer' ||
            $debitTransaction->status !== 'successful' ||
            $creditTransaction->status !== 'successful' ||
            (int) $debitTransaction->wallet_id !== (int) $transfer->sender_wallet_id ||
            (int) $creditTransaction->wallet_id !== (int) $transfer->recipient_wallet_id ||
            (int) $debitTransaction->user_id !== (int) $transfer->sender_user_id ||
            (int) $creditTransaction->user_id !== (int) $transfer->recipient_user_id ||
            $this->toMinorUnits((string) $debitTransaction->amount) !== $amountKobo ||
            $this->toMinorUnits((string) $creditTransaction->amount) !== $amountKobo
        ) {
            throw new RuntimeException(
                'The wallet transaction records do not match the completed transfer.'
            );
        }

        $debitAccount = $sender->role === 'agent' ? '2110' : '2100';
        $creditAccount = $recipient->role === 'agent' ? '2110' : '2100';

        $this->financialEventProcessor->process(
            'wallet.transfer',
            $transfer->reference,
            WalletTransfer::class,
            (int) $transfer->id,
            function () use (
                $transfer,
                $amount,
                $debitAccount,
                $creditAccount
            ) {
                return $this->journalPostingService->post(
                    [
                        'entry_number' => 'WT-' . $transfer->id,
                        'reference' => 'WALLET-TRANSFER-' . $transfer->id,
                        'event_type' => 'wallet.transfer',
                        'source_type' => WalletTransfer::class,
                        'source_id' => (int) $transfer->id,
                        'description' => 'Wallet liability transfer: ' . $transfer->reference,
                        'transaction_date' => (
                            $transfer->completed_at ?? now()
                        )->format('Y-m-d H:i:s'),
                        'currency' => 'NGN',
                    ],
                    [
                        [
                            'account_code' => $debitAccount,
                            'debit' => $amount,
                            'credit' => '0.00',
                        ],
                        [
                            'account_code' => $creditAccount,
                            'debit' => '0.00',
                            'credit' => $amount,
                        ],
                    ]
                );
            }
        );
    }
    private function resolveExistingTransfer(
        WalletTransfer $transfer,
        User $sender,
        User $recipient,
        int $amountInKobo
    ): WalletTransfer {
        if (
            (int) $transfer->sender_user_id !== (int) $sender->id ||
            (int) $transfer->recipient_user_id !== (int) $recipient->id ||
            $this->toMinorUnits((string) $transfer->amount) !== $amountInKobo
        ) {
            throw new RuntimeException(
                'This transfer request key has already been used for another transfer.'
            );
        }

        if ($transfer->status !== 'completed') {
            throw new RuntimeException(
                'This transfer is not completed. Please check your transaction history.'
            );
        }

        return $transfer->fresh([
            'sender',
            'recipient',
            'senderWallet',
            'recipientWallet',
        ]);
    }

    private function toMinorUnits(string $amount): int
    {
        $amount = trim($amount);

        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new RuntimeException('Invalid transfer amount.');
        }

        $naira = (int) $matches[1];
        $kobo = isset($matches[2])
            ? (int) str_pad($matches[2], 2, '0')
            : 0;

        return ($naira * 100) + $kobo;
    }

    private function toMoney(int $minorUnits): string
    {
        return intdiv($minorUnits, 100) . '.' .
            str_pad((string) ($minorUnits % 100), 2, '0', STR_PAD_LEFT);
    }
}
