<?php

namespace App\Services\AirtimeToCash;

use App\Models\AirtimeToCashTransaction;
use App\Models\JournalEntry;
use App\Models\WalletTransaction;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AirtimeToCashAccountingService
{
    public function __construct(
        private readonly FinancialEventProcessor $events,
        private readonly JournalPostingService $journals
    ) {
    }

    /**
     * Record the receivable created when an Airtime-to-Cash
     * conversion credits a customer's or agent's wallet.
     *
     * This does not confirm that the provider has paid BHK.
     */
    public function recordWalletCredit(
        AirtimeToCashTransaction $source,
        WalletTransaction $walletTransaction,
        ?int $postedBy = null
    ): JournalEntry {
        return DB::transaction(function () use (
            $source,
            $walletTransaction,
            $postedBy
        ): JournalEntry {
            $transaction = AirtimeToCashTransaction::query()
                ->lockForUpdate()
                ->findOrFail($source->getKey());

            $credit = WalletTransaction::query()
                ->lockForUpdate()
                ->findOrFail($walletTransaction->getKey());

            $user = $transaction->user;

            if (!$user || !$user->getKey()) {
                throw new RuntimeException(
                    'Airtime-to-Cash transaction has no valid wallet owner.'
                );
            }

            if (
                (int) $credit->user_id !== (int) $user->getKey()
                || $credit->type !== 'credit'
                || $credit->status !== 'successful'
                || $credit->category !== 'airtime_to_cash'
                || $credit->external_reference !==
                    'ATC-CREDIT-' . $transaction->reference
            ) {
                throw new RuntimeException(
                    'The wallet credit does not match the Airtime-to-Cash transaction.'
                );
            }

            $expectedAmount = $this->decimalAmount($transaction->cash_amount);
            $actualAmount = $this->decimalAmount($credit->amount);

            if ($expectedAmount !== $actualAmount || $expectedAmount === '0.00') {
                throw new RuntimeException(
                    'The wallet credit amount does not match the Airtime-to-Cash cash amount.'
                );
            }

            if (
                $transaction->wallet_transaction_id !== null
                && (int) $transaction->wallet_transaction_id !== (int) $credit->getKey()
            ) {
                throw new RuntimeException(
                    'A different wallet transaction is already linked to this conversion.'
                );
            }

            $role = strtolower((string) $user->role);

            if (!in_array($role, ['customer', 'user', 'agent'], true)) {
                throw new RuntimeException(
                    'Unsupported wallet owner role for Airtime-to-Cash accounting.'
                );
            }

            $liabilityAccount = $role === 'agent' ? '2110' : '2100';

            $journal = $this->events->process(
                'airtime_to_cash.wallet_credit',
                'ATC-WALLET-CREDIT-' . $transaction->getKey(),
                AirtimeToCashTransaction::class,
                (int) $transaction->getKey(),
                function () use (
                    $transaction,
                    $credit,
                    $expectedAmount,
                    $liabilityAccount,
                    $postedBy
                ): JournalEntry {
                    return $this->journals->post(
                        [
                            'entry_number' => 'ATC-CREDIT-' . $transaction->getKey(),
                            'reference' => 'ATC-WALLET-CREDIT-' . $transaction->getKey(),
                            'event_type' => 'airtime_to_cash.wallet_credit',
                            'source_type' => AirtimeToCashTransaction::class,
                            'source_id' => (int) $transaction->getKey(),
                            'description' => 'Airtime-to-Cash wallet credit; provider settlement receivable',
                            'transaction_date' => $credit->created_at?->format('Y-m-d H:i:s')
                                ?? now()->format('Y-m-d H:i:s'),
                            'currency' => 'NGN',
                        ],
                        [
                            [
                                'account_code' => '1140',
                                'debit' => $expectedAmount,
                                'credit' => '0.00',
                            ],
                            [
                                'account_code' => $liabilityAccount,
                                'debit' => '0.00',
                                'credit' => $expectedAmount,
                            ],
                        ],
                        $postedBy
                    );
                }
            );

            if (!$journal || $journal->status !== 'posted') {
                throw new RuntimeException(
                    'The Airtime-to-Cash receivable journal could not be confirmed.'
                );
            }

            $transaction->forceFill([
                'wallet_transaction_id' => $credit->getKey(),
            ])->save();

            return $journal;
        }, 3);
    }

    /**
     * Record a failed wallet-credit accounting attempt after the caller's
     * outer transaction has rolled back.
     */
    public function recordWalletCreditFailure(
        AirtimeToCashTransaction $source,
        \Throwable $exception
    ): void {
        $sourceId = (int) $source->getKey();

        if ($sourceId < 1) {
            return;
        }

        $this->events->recordFailure(
            'airtime_to_cash.wallet_credit',
            'ATC-WALLET-CREDIT-' . $sourceId,
            AirtimeToCashTransaction::class,
            $sourceId,
            $exception
        );
    }

    /**
     * Normalize a monetary database value without floating-point arithmetic.
     */
    private function decimalAmount(mixed $amount): string
    {
        $value = trim((string) $amount);

        if (!preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/', $value)) {
            throw new RuntimeException(
                'Invalid monetary amount in Airtime-to-Cash accounting.'
            );
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = str_pad($fraction, 2, '0');

        if (strlen($whole) > 15) {
            throw new RuntimeException(
                'Airtime-to-Cash amount exceeds supported precision.'
            );
        }

        return $whole . '.' . $fraction;
    }
}
