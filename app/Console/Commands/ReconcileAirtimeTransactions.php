<?php

namespace App\Console\Commands;

use App\Models\AirtimeTransaction;
use App\Services\Airtime\AirtimeProviderRouter;
use App\Services\Airtime\AirtimeProviderStatusCheckArchive;
use App\Services\Airtime\AirtimeTransactionProcessor;
use Illuminate\Console\Command;
use Throwable;

class ReconcileAirtimeTransactions extends Command
{
    protected $signature = 'airtime:reconcile-status {--limit=50 : Maximum pending transactions to check per run}';

    protected $description = 'Verify pending airtime transactions with their original providers and safely resolve confirmed outcomes.';

    public function handle(
        AirtimeProviderRouter $router,
        AirtimeTransactionProcessor $processor,
        AirtimeProviderStatusCheckArchive $archive
    ): int {
        $limit = max(1, min(500, (int) $this->option('limit')));

        $invalidProviderReferences = [
            'not generated',
            'not_generated',
            'n/a',
            'na',
            'null',
            'none',
            'undefined',
            '-',
        ];

        $referencePlaceholders = implode(
            ',',
            array_fill(0, count($invalidProviderReferences), '?')
        );

        $transactions = AirtimeTransaction::query()
            ->where('status', 'pending')
            ->whereNotNull('provider')
            ->where('provider', '<>', '')
            ->whereNotNull('provider_reference')
            ->where('provider_reference', '<>', '')
            ->whereRaw(
                "LOWER(TRIM(provider_reference)) NOT IN ({$referencePlaceholders})",
                $invalidProviderReferences
            )
            // Rotate through older pending rows first. Ordering only by ID
            // would permanently starve newer transactions when the oldest
            // batch remains pending across reconciliation runs.
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $checked = 0;
        $resolved = 0;
        $errors = 0;

        foreach ($transactions as $transaction) {
            $providerReference = trim(
                (string) $transaction->provider_reference
            );

            // Phase 1: query the original provider.
            try {
                $provider = $router->getForStatusCheck(
                    (string) $transaction->provider
                );

                $result = $provider->checkStatus($providerReference);

                $classification = strtolower(trim(
                    (string) ($result['status'] ?? 'unknown')
                ));

                if (!in_array(
                    $classification,
                    ['delivered', 'failed', 'pending'],
                    true
                )) {
                    $classification = 'unknown';
                }
            } catch (Throwable $exception) {
                $errors++;
                report($exception);

                // Record the provider-query failure if archiving is available.
                try {
                    $archive->record(
                        $transaction,
                        (string) $transaction->provider,
                        $providerReference,
                        'scheduled_provider_status_check',
                        'unknown',
                        null,
                        $exception->getMessage()
                    );
                } catch (Throwable $archiveException) {
                    report($archiveException);
                }

                continue;
            }

            // Phase 2: archive the response before processing.
            try {
                $archiveId = $archive->record(
                    $transaction,
                    $provider->name(),
                    $providerReference,
                    'scheduled_provider_status_check',
                    $classification,
                    $result
                );
            } catch (Throwable $archiveException) {
                $errors++;
                report($archiveException);
                continue;
            }

            $checked++;

            // Phase 3: process using only the archive ID and compact metadata.
            try {
                $processed = $processor->processVerifiedOutcome(
                    $transaction,
                    $classification,
                    [
                        'verification_source' => 'scheduled_provider_status_check',
                        'provider' => $provider->name(),
                        'provider_reference' => $providerReference,
                        'status_check_archive_id' => $archiveId,
                        'status_check' => [
                            'checked_at' => now()->toIso8601String(),
                            'provider' => $provider->name(),
                            'provider_reference' => $providerReference,
                            'adapter_classification' => $classification,
                            'archive_id' => $archiveId,
                        ],
                    ]
                );

                if (in_array(
                    $processed->status,
                    ['successful', 'reversed'],
                    true
                )) {
                    $resolved++;
                }
            } catch (Throwable $processorException) {
                $errors++;
                report($processorException);
            }
        }

        $skipped = AirtimeTransaction::query()
            ->where('status', 'pending')
            ->where(function ($query) use (
                $invalidProviderReferences,
                $referencePlaceholders
            ) {
                $query->whereNull('provider')
                    ->orWhere('provider', '')
                    ->orWhereNull('provider_reference')
                    ->orWhere('provider_reference', '')
                    ->orWhereRaw(
                        "LOWER(TRIM(provider_reference)) IN ({$referencePlaceholders})",
                        $invalidProviderReferences
                    );
            })
            ->count();

        $this->info(
            "Airtime reconciliation completed. Checked: {$checked}; resolved: {$resolved}; errors: {$errors}; pending without provider/reference: {$skipped}."
        );
        $this->comment(
            'No purchase requests were retried. Failed classifications remain pending until independent refund evidence is validated. No automatic refunds are currently enabled.'
        );

        return self::SUCCESS;
    }


}
