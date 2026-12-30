<?php

namespace App\Console\Commands;

use App\Models\AirtimeToCashTransaction;
use App\Services\AirtimeToCash\AirtimeToCashResolutionService;
use App\Services\AirtimeToCash\Providers\AirtimeToCashProviderRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcileAirtimeToCashTransactions extends Command
{
    protected $signature = 'airtime-to-cash:reconcile-status
                            {--limit=50 : Maximum pending transactions to check}';

    protected $description = 'Reconcile pending Airtime-to-Cash transactions against their original providers.';

    public function handle(
        AirtimeToCashProviderRegistry $registry,
        AirtimeToCashResolutionService $resolutionService
    ): int {
        $limit = max(1, min(500, (int) $this->option('limit')));

        $claimCutoff = now()->subMinutes(10);

        $transactions = AirtimeToCashTransaction::query()
            ->with(['providerRecord', 'user'])
            ->where('status', 'pending')
            ->whereNotNull('provider_id')
            ->whereNotNull('provider_reference')
            ->where(function ($query) use ($claimCutoff) {
                $query->whereNull('last_status_checked_at')
                    ->orWhere('last_status_checked_at', '<=', $claimCutoff);
            })
            ->orderBy('last_status_checked_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($transactions->isEmpty()) {
            $this->info('No pending Airtime-to-Cash transactions require reconciliation.');

            return self::SUCCESS;
        }

        $checked = 0;
        $resolved = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($transactions as $transaction) {
            $provider = $transaction->providerRecord;

            if (! $provider) {
                $skipped++;
                $this->warn("Skipped {$transaction->reference}: provider record is unavailable.");
                continue;
            }

            // Atomically claim this transaction before making an external request.
            // Another reconciliation process can claim it only after this lease expires.
            $claimedAt = now();

            $claimed = AirtimeToCashTransaction::query()
                ->whereKey($transaction->id)
                ->where('status', 'pending')
                ->where(function ($query) use ($claimCutoff) {
                    $query->whereNull('last_status_checked_at')
                        ->orWhere('last_status_checked_at', '<=', $claimCutoff);
                })
                ->update([
                    'last_status_checked_at' => $claimedAt,
                ]);

            if ($claimed !== 1) {
                $skipped++;
                continue;
            }

            try {
                $adapter = $registry->adapterForProvider($provider);

                $providerResult = $adapter->checkSwapStatus(
                    $transaction->provider_reference
                );

                $outcome = $adapter->classifyStatus($providerResult);

                if (! in_array($outcome, [
                    'delivered',
                    'failed',
                    'pending',
                    'unknown',
                ], true)) {
                    $outcome = 'unknown';
                }

                // Final outcomes require explicit verification by the adapter.
                if (
                    in_array($outcome, ['delivered', 'failed'], true) &&
                    ($providerResult['verified'] ?? false) !== true
                ) {
                    $outcome = 'unknown';
                }

                $resolutionService->resolve(
                    $transaction,
                    $outcome,
                    [
                        'verified' => ($providerResult['verified'] ?? false) === true,
                        'provider_status' => $providerResult['provider_status'] ?? null,
                        'message' => $providerResult['message'] ?? null,
                        'received_amount' => $providerResult['received_amount'] ?? null,
                        'response' => $providerResult,
                    ]
                );

                $checked++;

                if (in_array($outcome, ['delivered', 'failed'], true)) {
                    $resolved++;
                    $this->info(
                        "{$transaction->reference}: {$outcome}."
                    );
                } else {
                    $this->line(
                        "{$transaction->reference}: {$outcome}; awaiting confirmation."
                    );
                }
            } catch (Throwable $exception) {
                $errors++;

                Log::warning('Airtime-to-Cash reconciliation failed.', [
                    'transaction_id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'provider' => $provider->code,
                    'error' => $exception->getMessage(),
                ]);

                $this->warn(
                    "{$transaction->reference}: reconciliation error; transaction remains unchanged."
                );
            }
        }

        $this->newLine();
        $this->info(
            "Checked: {$checked} | Resolved: {$resolved} | Skipped: {$skipped} | Errors: {$errors}"
        );

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
