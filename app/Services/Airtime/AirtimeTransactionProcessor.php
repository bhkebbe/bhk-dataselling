<?php

namespace App\Services\Airtime;

use App\Models\AirtimeTransaction;
use App\Models\AirtimeProviderStatusCheck;
use App\Services\Finance\BusinessFinancialService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Notifications\TransactionNotification;
use Throwable;
use RuntimeException;

class AirtimeTransactionProcessor
{
    public function __construct(
        private WalletService $walletService,
        private BusinessFinancialService $businessFinancialService,
        private ServiceTransactionAccountingService $treasuryAccounting
    ) {
    }

    /**
     * Process an independently verified provider outcome.
     *
     * Accepted outcomes:
     * delivered, failed, pending, unknown.
     */
    public function processVerifiedOutcome(
        AirtimeTransaction $transaction,
        string $outcome,
        ?array $providerDetails = null
    ): AirtimeTransaction {

        $outcome = strtolower(trim($outcome));

        if (!in_array(
            $outcome,
            ['delivered', 'failed', 'pending', 'unknown'],
            true
        )) {
            throw new RuntimeException(
                'Unsupported airtime transaction outcome.'
            );
        }

        $shouldNotify = false;
        $result = DB::transaction(function () use (&$shouldNotify,
            $transaction,
            $outcome,
            $providerDetails
        ) {
            $locked = AirtimeTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Never resolve an already completed transaction again.
            if ($locked->status !== 'pending') {
                return $locked;
            }

            $providerResponse = $this->preserveProviderResponse(
                $locked->provider_response,
                $outcome,
                $providerDetails
            );

            if ($outcome === 'delivered') {

                $verificationSource = $providerDetails['verification_source'] ?? null;

                if (in_array($verificationSource, [
                    'admin_provider_status_check',
                    'scheduled_provider_status_check',
                ], true)) {
                    $statusCheck = $providerDetails['status_check'] ?? [];

                    $archiveId = filter_var(
                        $providerDetails['status_check_archive_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    $archivedCheck = $archiveId
                        ? AirtimeProviderStatusCheck::query()
                            ->whereKey($archiveId)
                            ->where('airtime_transaction_id', $locked->id)
                            ->first()
                        : null;

                    $result = $archivedCheck
                        ? json_decode(
                            (string) $archivedCheck->provider_response,
                            true
                        )
                        : null;

                    $result = is_array($result) ? $result : [];

                    $raw = is_array($result['raw'] ?? null)
                        ? $result['raw']
                        : [];

                    $body = $raw['body'] ?? $result['body'] ?? [];

                    $actualStatus = strtolower(trim((string) (
                        data_get($body, 'Status')
                        ?? data_get($body, 'data.Status')
                        ?? data_get($body, 'transaction.Status')
                        ?? ''
                    )));

                    $originalReference = trim((string) (
                        $locked->provider_reference ?? ''
                    ));

                    $checkedReference = trim((string) (
                        $providerDetails['provider_reference'] ?? ''
                    ));

                    $archivedReference = trim((string) (
                        $archivedCheck?->provider_reference ?? ''
                    ));

                    $returnedReference = $result['returned_provider_reference'] ?? null;

                    $httpStatus = $archivedCheck?->http_status;

                    $validAccessVtuDelivery =
                        $archivedCheck !== null
                        && strtolower((string) $locked->provider) === 'accessvtu'
                        && strtolower((string) ($providerDetails['provider'] ?? '')) === 'accessvtu'
                        && strtolower((string) ($statusCheck['provider'] ?? '')) === 'accessvtu'
                        && strtolower((string) ($archivedCheck->provider ?? '')) === 'accessvtu'
                        && ($result['provider'] ?? null) === 'accessvtu'
                        && $archivedCheck->verification_source === $verificationSource
                        && $archivedCheck->adapter_classification === 'delivered'
                        && $originalReference !== ''
                        && hash_equals($originalReference, $checkedReference)
                        && hash_equals($originalReference, $archivedReference)
                        && is_string($returnedReference)
                        && hash_equals($originalReference, trim($returnedReference))
                        && $archivedCheck->reference_verified === true
                        && is_numeric($httpStatus)
                        && (int) $httpStatus >= 200
                        && (int) $httpStatus < 300
                        && $archivedCheck->http_successful === true
                        && ($result['status'] ?? null) === 'delivered'
                        && in_array($actualStatus, [
                            'delivered',
                            'successful',
                            'success',
                            'completed',
                        ], true);

                    if (!$validAccessVtuDelivery) {
                        $providerResponse['delivery_authorization'] = [
                            'authorized' => false,
                            'reason' => 'Automated delivery evidence failed strict AccessVTU reference or response validation.',
                            'checked_at' => now()->toIso8601String(),
                        ];

                        $locked->update([
                            'status' => 'pending',
                            'provider_response' => $this->encodeResponse(
                                $providerResponse
                            ),
                        ]);

                        return $locked->fresh();
                    }

                    $providerResponse['delivery_authorization'] = [
                        'authorized' => true,
                        'reason' => 'AccessVTU delivery response and transaction reference independently validated.',
                        'checked_at' => now()->toIso8601String(),
                    ];
                } elseif (
                    $verificationSource !== 'manual_admin_resolution'
                    || !is_numeric($providerDetails['resolved_by'] ?? null)
                    || (int) ($providerDetails['resolved_by'] ?? 0) <= 0
                    || strlen(trim((string) ($providerDetails['resolution_note'] ?? ''))) < 10
                ) {
                    $providerResponse['delivery_authorization'] = [
                        'authorized' => false,
                        'reason' => 'Delivery verification source or manual admin evidence is invalid.',
                        'checked_at' => now()->toIso8601String(),
                    ];

                    $locked->update([
                        'status' => 'pending',
                        'provider_response' => $this->encodeResponse(
                            $providerResponse
                        ),
                    ]);

                    return $locked->fresh();
                }

                $locked->update([
                    'status' => 'successful',
                    'resolved_at' => now(),
                    'resolved_by' => $providerDetails['resolved_by'] ?? null,
                    'resolution_note' => $providerDetails['resolution_note']
                        ?? 'Airtime delivery independently confirmed.',
                    'provider_response' => $this->encodeResponse(
                        $providerResponse
                    ),
                ]);

                $locked->refresh();

                // Record the sale in the business financial ledger.
                // Provider cost remains unknown until verified.
                $this->businessFinancialService->recordSuccessful(
                    $locked,
                    [
                        'service_code' => 'airtime',

                        'sales_amount' => $locked->charged_amount
                            ?: $locked->amount,

                        'provider_cost' => null,

                        'agent_commission' => $locked->commission ?? 0,

                        'provider_code' => $locked->provider,

                        'provider_reference' => $locked->provider_reference,

                        'cost_source' => null,

                        'currency' => 'NGN',

                        'occurred_at' => $locked->resolved_at,

                        'metadata' => [
                            'network' => $locked->network,
                            'phone_number' => $locked->phone_number,
                            'face_value' => $locked->amount,
                            'discount_rate' => $locked->discount_rate,
                            'discount_amount' => $locked->discount_amount,
                            'verification_source' => $providerDetails['verification_source'] ?? null,
                            'status_check_archive_id' => $providerDetails['status_check_archive_id'] ?? null,
                            'provider_reference' => $locked->provider_reference,
                        ],
                    ]
                );

                $this->treasuryAccounting->recordDelivery($locked, 'airtime');
                $shouldNotify = true;

                return $locked->fresh();
            }

            if ($outcome === 'failed') {

                /*
                 * Fail closed: a failed classification alone is not
                 * sufficient evidence to authorize a wallet refund.
                 *
                 * Provider-specific authorization will be implemented
                 * after the provider response validators are completed.
                 */
                // Refunds remain disabled until this processor independently
                // validates provider-specific non-debit or reversal evidence.
                // Never trust a refund authorization flag supplied by a caller.
                $providerResponse['refund_authorization'] = [
                    'authorized' => false,
                    'reason' => 'Provider-specific refund evidence validation is not yet implemented.',
                    'checked_at' => now()->toIso8601String(),
                ];

                $locked->update([
                    'status' => 'pending',
                    'provider_response' => $this->encodeResponse(
                        $providerResponse
                    ),
                ]);

                return $locked->fresh();

            }

            // Pending and unknown outcomes never trigger refunds
            // or confirmed financial entries.
            $locked->update([
                'status' => 'pending',
                'provider_response' => $this->encodeResponse(
                    $providerResponse
                ),
            ]);

            return $locked->fresh();

        }, 5);

        if ($shouldNotify) {
            try {
                $result->loadMissing('user');
                if ($result->user) {
                    $result->user->notify(new TransactionNotification(
                        'Airtime purchase successful',
                        'Your ' . strtoupper((string) $result->network) . ' airtime purchase of ₦' . number_format((float) ($result->charged_amount ?: $result->amount), 2) . ' for ' . (string) $result->phone_number . ' was successfully delivered.',
                        'success'
                    ));
                }
            } catch (Throwable $exception) {
                Log::warning('Airtime transaction notification failed.', [
                    'airtime_transaction_id' => $result->id,
                    'user_id' => $result->user_id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /**
     * Preserve the original provider response and append verification history.
     */
    private function preserveProviderResponse(
        mixed $existingResponse,
        string $outcome,
        ?array $providerDetails
    ): array {

        if (is_array($existingResponse)) {
            $response = $existingResponse;
        } elseif (is_string($existingResponse)) {
            $decoded = json_decode($existingResponse, true);

            if (is_array($decoded)) {
                $response = $decoded;
            } elseif ($existingResponse !== '') {
                $response = [
                    'original_provider_response' => $existingResponse,
                ];
            } else {
                $response = [];
            }
        } else {
            $response = [];
        }

        $source = $providerDetails['verification_source']
            ?? 'trusted_confirmation';

        $verificationDetails = $providerDetails;

        // Keep status-check metadata here, but avoid duplicating its full
        // provider response. The complete response remains in status_check_history.
        if (
            isset($verificationDetails['status_check']) &&
            is_array($verificationDetails['status_check'])
        ) {
            unset($verificationDetails['status_check']['response']);
        }

        $verification = [
            'verification_source' => $source,
            'verified_outcome' => $outcome,
            'verified_at' => now()->toIso8601String(),
            'provider_details' => $verificationDetails,
        ];

        $history = $response['verification_history'] ?? [];

        if (!is_array($history)) {
            $history = [];
        }

        $history[] = $verification;

        if (
            isset($providerDetails['status_check'])
            && is_array($providerDetails['status_check'])
        ) {
            $statusHistory = $response['status_check_history'] ?? [];

            if (!is_array($statusHistory)) {
                $statusHistory = [];
            }

            $statusCheck = $providerDetails['status_check'];

            $statusCheck['adapter_classification_unverified'] =
                $statusCheck['adapter_classification'] ?? $outcome;

            $statusHistory[] = $statusCheck;

            $response['status_check_history'] = $statusHistory;
            $response['last_status_check'] = $statusCheck;
        }

        $response['verification'] = $verification;
        $response['verification_history'] = $history;
        $response['adapter_classification_unverified'] = $outcome;

        return $response;
    }

    /**
     * Encode provider and verification information safely.
     */
    private function encodeResponse(array $response): string
    {
        return json_encode(
            $response,
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE |
            JSON_THROW_ON_ERROR
        );
    }
}
