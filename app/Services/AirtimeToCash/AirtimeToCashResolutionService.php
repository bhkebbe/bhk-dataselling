<?php

namespace App\Services\AirtimeToCash;

use App\Models\AirtimeToCashTransaction;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class AirtimeToCashResolutionService
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly AirtimeToCashAccountingService $accountingService
    ) {}

    /**
     * Resolve a transaction using an outcome classified by a trusted
     * provider adapter after checking the provider's verified response.
     *
     * Supported outcomes: delivered, failed, pending, unknown.
     */
    public function resolve(
        AirtimeToCashTransaction $transaction,
        string $outcome,
        array $providerResult = []
    ): AirtimeToCashTransaction {
        if (!in_array($outcome, ['delivered', 'failed', 'pending', 'unknown'], true)) {
            throw new InvalidArgumentException('Unsupported Airtime-to-Cash outcome.');
        }

        $accountingAttempted = false;

        try {
            return DB::transaction(function () use (
                $transaction,
                $outcome,
                $providerResult,
                &$accountingAttempted
            ) {
            $locked = AirtimeToCashTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            $history = $locked->status_history ?? [];

            $history[] = [
                'checked_at' => now()->toIso8601String(),
                'outcome' => $outcome,
                'provider_status' => $providerResult['provider_status'] ?? null,
                'message' => $providerResult['message'] ?? null,
            ];

            $locked->status_history = $history;
            $locked->last_status_checked_at = now();
            $locked->status_check_attempts = (int) $locked->status_check_attempts + 1;

            if (!empty($providerResult['provider_status'])) {
                $locked->provider_status = (string) $providerResult['provider_status'];
            }

            if (array_key_exists('response', $providerResult)) {
                $locked->provider_response = $providerResult['response'];
            }

            // Never change a transaction that has already been resolved.
            if (in_array($locked->status, ['successful', 'failed', 'reversed'], true)) {
                $locked->save();
                return $locked->fresh(['walletTransaction', 'providerRecord']);
            }

            if (in_array($outcome, ['pending', 'unknown'], true)) {
                $locked->resolution_note = $providerResult['message']
                    ?? 'Provider has not confirmed a final outcome.';
                $locked->save();

                return $locked->fresh(['walletTransaction', 'providerRecord']);
            }

            if (empty($providerResult['verified'])) {
                throw new RuntimeException(
                    'Airtime-to-Cash cannot be resolved without a verified final provider outcome.'
                );
            }

            if ($outcome === 'delivered') {
                $creditAmount = round((float) $locked->cash_amount, 2);

                if ($creditAmount <= 0) {
                    throw new RuntimeException('The confirmed customer credit amount is invalid.');
                }

                $walletTransaction = $this->walletService->credit(
                    $locked->user,
                    $creditAmount,
                    'airtime_to_cash',
                    'Airtime-to-Cash conversion: ' . $locked->reference,
                    'ATC-CREDIT-' . $locked->reference
                );

                $accountingAttempted = true;

                $this->accountingService->recordWalletCredit(
                    $locked,
                    $walletTransaction
                );

                $locked->wallet_transaction_id = $walletTransaction->id;
                $locked->received_amount = isset($providerResult['received_amount'])
                    ? round((float) $providerResult['received_amount'], 2)
                    : null;
                $locked->status = 'successful';
                $locked->resolved_at = now();
                $locked->resolution_note = 'Provider confirmed successful receipt.';
            } elseif ($outcome === 'failed') {
                $locked->status = 'failed';
                $locked->resolved_at = now();
                $locked->resolution_note = $providerResult['message']
                    ?? 'Provider confirmed final failure. No wallet credit was issued.';
            }

            $locked->save();

            return $locked->fresh(['walletTransaction', 'providerRecord']);
            });
        } catch (\Throwable $exception) {
            if ($accountingAttempted) {
                $this->accountingService->recordWalletCreditFailure(
                    $transaction,
                    $exception
                );
            }

            throw $exception;
        }
    }
}
