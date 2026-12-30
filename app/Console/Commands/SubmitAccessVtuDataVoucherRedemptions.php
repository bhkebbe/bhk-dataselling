<?php

namespace App\Console\Commands;

use App\Services\Providers\AccessVtuDataProvider;
use App\Services\Providers\DataVoucherProviderFundReservationService;
use App\Services\Providers\ProviderBalanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SubmitAccessVtuDataVoucherRedemptions extends Command
{
    protected $signature = 'accessvtu:submit-data-voucher-redemptions {--limit=20}';

    protected $description = 'Submit queued WhatsApp data voucher redemptions once through AccessVTU.';

    public function handle(
        ProviderBalanceService $balanceService,
        DataVoucherProviderFundReservationService $reservationService,
        AccessVtuDataProvider $provider
    ): int {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);

        if ($limit === false || $limit < 1 || $limit > 100) {
            $this->error('The limit must be between 1 and 100.');

            return self::FAILURE;
        }

        if (!$provider->isAvailable()) {
            $this->error('AccessVTU is unavailable. No voucher redemptions were claimed.');

            return self::FAILURE;
        }

        $ids = DB::table('data_voucher_redemptions')
            ->where('status', 'queued')
            ->whereNotNull('recipient_phone')
            ->whereNotNull('provider_variation_id')
            ->whereNotNull('provider_cost')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $attempted = 0;
        $skipped = 0;
        $uncertain = 0;

        foreach ($ids as $id) {
            $redemptionId = (int) $id;

            try {
                // Refresh the provider balance before attempting a reservation.
                $balance = $balanceService->refreshAccessVtuBalance();

                if (($balance['verified'] ?? false) !== true) {
                    throw new \RuntimeException(
                        'AccessVTU balance verification failed.'
                    );
                }

                $reservationService->reserveForRedemption($redemptionId);

                // Claim the redemption and its reservation in one transaction.
                $claim = $reservationService->claimForSubmission($redemptionId);

                if ($claim === null) {
                    $skipped++;
                    continue;
                }
                $attempted++;

                try {
                    $response = $provider->purchaseData(
                        [
                            'provider' => 'accessvtu',
                            'variation_id' => $claim['variation_id'],
                        ],
                        $claim['phone'],
                        $claim['reference']
                    );

                    // Keep the submitted request ID canonical for reconciliation.
                    $providerReference = $claim['reference'];
                    $returnedReference = $response['provider_reference'] ?? null;
                    $referenceMismatch = is_string($returnedReference)
                        && trim($returnedReference) !== ''
                        && !hash_equals($providerReference, trim($returnedReference));

                    $referenceWarning = $referenceMismatch
                        ? 'AccessVTU returned a reference different from the submitted request reference; manual reconciliation is required.'
                        : null;

                    DB::transaction(function () use (
                        $redemptionId,
                        $claim,
                        $response,
                        $providerReference,
                        $referenceWarning
                    ): void {
                        $now = now();
                        $encodedResponse = json_encode(
                            $response,
                            JSON_UNESCAPED_SLASHES
                            | JSON_INVALID_UTF8_SUBSTITUTE
                        );

                        DB::table('data_voucher_redemptions')
                            ->where('id', $redemptionId)
                            ->where('status', 'submitting')
                            ->update([
                                'provider_reference' => $providerReference,
                                'provider_outcome' => 'unknown',
                                'provider_response' => $encodedResponse,
                                'last_error' => $referenceWarning,
                                'updated_at' => $now,
                            ]);

                        DB::table('data_voucher_redemption_attempts')
                            ->where('id', $claim['attempt_id'])
                            ->update([
                                'provider_reference' => $providerReference,
                                'outcome' => 'unknown',
                                'response_data' => $encodedResponse,
                                'error_message' => $referenceWarning,
                                'finished_at' => $now,
                                'updated_at' => $now,
                            ]);
                    });

                    if ($referenceMismatch) {
                        Log::warning('AccessVTU returned a different voucher transaction reference; manual reconciliation is required.', [
                            'redemption_id' => $redemptionId,
                            'submitted_reference' => $providerReference,
                            'returned_reference' => trim($returnedReference),
                        ]);
                    } else {
                        Log::info('AccessVTU voucher submission returned; delivery verification remains required.', [
                            'redemption_id' => $redemptionId,
                            'reference' => $providerReference,
                            'provider_reference' => $returnedReference,
                        ]);
                    }
                } catch (Throwable $exception) {
                    /*
                     * The request may have reached AccessVTU. Keep the
                     * redemption submitting and funds uncertain. Never retry.
                     */
                    DB::transaction(function () use (
                        $redemptionId,
                        $claim,
                        $exception
                    ): void {
                        $now = now();
                        $safeError = 'Submission outcome uncertain: '
                            . get_class($exception);

                        DB::table('data_voucher_redemptions')
                            ->where('id', $redemptionId)
                            ->where('status', 'submitting')
                            ->update([
                                'provider_outcome' => 'unknown',
                                'last_error' => $safeError,
                                'updated_at' => $now,
                            ]);

                        DB::table('data_voucher_redemption_attempts')
                            ->where('id', $claim['attempt_id'])
                            ->update([
                                'outcome' => 'unknown',
                                'error_message' => $safeError,
                                'finished_at' => $now,
                                'updated_at' => $now,
                            ]);
                    });

                    $uncertain++;

                    Log::error('AccessVTU voucher submission outcome is uncertain; automatic retry is prohibited.', [
                        'redemption_id' => $redemptionId,
                        'reference' => $claim['reference'],
                        'exception_class' => get_class($exception),
                    ]);
                }
            } catch (Throwable $exception) {
                $skipped++;

                Log::warning('AccessVTU voucher redemption was not submitted because pre-submission checks failed.', [
                    'redemption_id' => $redemptionId,
                    'exception_class' => get_class($exception),
                    'reason' => substr($exception->getMessage(), 0, 500),
                ]);
            }
        }

        $this->info(
            "Submission requests: {$attempted}; skipped: {$skipped}; "
            . "uncertain submissions: {$uncertain}; delivery confirmations: 0."
        );

        return self::SUCCESS;
    }
}
