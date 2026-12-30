<?php

namespace App\Console\Commands;

use App\Models\DataPurchaseOutbox;
use App\Models\DataTransaction;
use App\Services\ProviderRouter;
use App\Services\Providers\ProviderBalanceService;
use App\Services\Providers\ProviderFundReservationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SubmitAccessVtuDataOutbox extends Command
{
    protected $signature = 'accessvtu:submit-data-outbox {--limit=20}';

    protected $description = 'Submit ready AccessVTU data instructions once through the durable outbox.';

    public function handle(
        ProviderRouter $providerRouter,
        ProviderBalanceService $balanceService,
        ProviderFundReservationService $reservationService
    ): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);

        if ($limit === false || $limit < 1 || $limit > 100) {
            $this->error('The limit must be between 1 and 100.');
            return self::FAILURE;
        }

        try {
            $provider = $providerRouter->provider('accessvtu');
        } catch (Throwable $exception) {
            Log::error('AccessVTU outbox worker could not resolve its provider.', [
                'exception_class' => get_class($exception),
            ]);

            $this->error('AccessVTU provider is unavailable. No outbox instructions were claimed.');
            return self::FAILURE;
        }

        if (!$provider->isAvailable()) {
            $this->error('AccessVTU is not configured or available. No outbox instructions were claimed.');
            return self::FAILURE;
        }

        $ids = DataPurchaseOutbox::query()
            ->where('provider', 'accessvtu')
            ->where('status', DataPurchaseOutbox::STATUS_READY)
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $attempted = 0;
        $skipped = 0;
        $exceptions = 0;

        foreach ($ids as $id) {
            $outbox = null;

            try {
                // Refresh the provider balance outside the database transaction.
                $balanceResult = $balanceService->refreshAccessVtuBalance();

                if (($balanceResult['verified'] ?? false) !== true) {
                    throw new RuntimeException(
                        (string) ($balanceResult['error'] ?? 'AccessVTU balance verification failed.')
                    );
                }

                $dataTransactionId = (int) DataPurchaseOutbox::query()
                    ->whereKey($id)
                    ->value('data_transaction_id');

                if ($dataTransactionId < 1) {
                    throw new RuntimeException('The outbox instruction has no valid data transaction.');
                }

                // The final funds check and outbox claim now commit atomically.
                $claim = $reservationService->claimForSubmission($dataTransactionId);

                $outbox = DataPurchaseOutbox::query()->find($claim['outbox_id']);

                if (!$outbox) {
                    throw new RuntimeException(
                        'The outbox was claimed but could not be reloaded; manual review is required.'
                    );
                }
            } catch (Throwable $exception) {
                $skipped++;

                Log::warning('AccessVTU outbox instruction retained or held for review because pre-submission verification failed.', [
                    'outbox_id' => $id,
                    'exception_class' => get_class($exception),
                    'reason' => substr($exception->getMessage(), 0, 500),
                ]);

                continue;
            }

            if (!$outbox) {
                $skipped++;
                continue;
            }

            try {
                $attempted++;

                $response = $provider->purchaseData(
                    [
                        'provider' => 'accessvtu',
                        'variation_id' => $outbox->variation_id,
                        'request_payload' => $outbox->request_payload,
                    ],
                    $outbox->phone_number,
                    $outbox->reference
                );

                $providerReference = data_get(
                    $response,
                    'provider_reference',
                    $outbox->reference
                );

                DB::transaction(function () use (
                    $outbox,
                    $response,
                    $providerReference
                ) {
                    $outbox->update([
                        'submitted_at' => now(),
                        'provider_reference' => $providerReference,
                        'provider_response' => $response,
                        'last_error' => null,
                    ]);

                    DataTransaction::query()
                        ->whereKey($outbox->data_transaction_id)
                        ->where('status', 'pending')
                        ->update([
                            'provider_reference' => $providerReference,
                            'provider_response' => json_encode([
                                'provider' => 'accessvtu',
                                'provider_reference' => $providerReference,
                                'outcome' => data_get($response, 'outcome'),
                                'provider_status' => data_get($response, 'provider_status'),
                                'http_status' => data_get($response, 'http_status'),
                                'http_successful' => data_get($response, 'http_successful'),
                                'verification_required' => true,
                                'original_response_stored_in_outbox' => true,
                            ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
                        ]);
                });

                Log::info('AccessVTU data purchase request returned; delivery verification remains required.', [
                    'reference' => $outbox->reference,
                    'outbox_id' => $outbox->id,
                ]);
            } catch (Throwable $exception) {
                /*
                 * The request may have reached AccessVTU. Preserve
                 * submission_unknown and never retry automatically.
                 */
                $outbox->update([
                    'last_error' => 'Submission exception: ' . get_class($exception),
                ]);

                $exceptions++;

                Log::error('AccessVTU outbox submission outcome is uncertain.', [
                    'reference' => $outbox->reference,
                    'outbox_id' => $outbox->id,
                    'exception_class' => get_class($exception),
                ]);
            }
        }

        $this->info("Requests attempted: {$attempted}; skipped: {$skipped}; exceptions: {$exceptions}; delivery confirmed: 0 (verification required).");

        return self::SUCCESS;
    }
}
