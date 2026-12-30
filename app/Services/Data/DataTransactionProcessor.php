<?php

namespace App\Services\Data;

use App\Models\DataTransaction;
use App\Models\WalletTransaction;
use App\Services\Finance\BusinessFinancialService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use App\Services\Providers\ProviderFundReservationService;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DataTransactionProcessor
{
    public function __construct(
        private WalletService $walletService,
        private BusinessFinancialService $businessFinancialService,
        private ServiceTransactionAccountingService $treasuryAccounting,
        private ProviderFundReservationService $providerFundReservation
    ) {
    }

    /**
     * Process an independently verified provider outcome.
     *
     * Accepted outcomes: delivered, failed, pending, unknown.
     */
    public function processVerifiedOutcome(
        DataTransaction $transaction,
        string $outcome,
        ?array $providerDetails = null
    ): DataTransaction {
        $outcome = strtolower(trim($outcome));

        if (!in_array($outcome, [
            'delivered',
            'failed',
            'pending',
            'unknown',
        ], true)) {
            throw new RuntimeException(
                'Unsupported Data transaction outcome.'
            );
        }

        return DB::transaction(function () use (
            $transaction,
            $outcome,
            $providerDetails
        ) {
            $locked = DataTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Completed transactions must never be resolved twice.
            if ($locked->status !== 'pending') {
                return $locked;
            }
            // SMEAPI terminal outcomes remain blocked until its status response
            // contract can independently verify delivery or non-delivery.
            if (
                $locked->provider === 'smeapi'
                && in_array($outcome, ['delivered', 'failed'], true)
            ) {
                throw new RuntimeException(
                    'SMEAPI transaction resolution is blocked until independently verifiable provider status evidence is available.'
                );
            }

            // AccessVTU delivery requires independent, reference-matched confirmation.
            if ($locked->provider === 'accessvtu' && $outcome === 'delivered') {
                $verifiedReference = $providerDetails['reference_verified'] ?? false;
                $verifiedSource = $providerDetails['verification_source'] ?? null;
                $verifiedStatus = strtolower(trim((string) ($providerDetails['provider_status'] ?? '')));

                if (
                    $verifiedReference !== true
                    || $verifiedSource !== 'accessvtu_transaction_query'
                    || $verifiedStatus !== 'successful'
                ) {
                    throw new RuntimeException(
                        'AccessVTU delivery cannot be completed without independently verified transaction status and matching reference.'
                    );
                }

                $this->providerFundReservation->markConsumed(
                    $locked->id,
                    $locked->provider_reference ?: $locked->reference,
                    'AccessVTU delivery independently verified.'
                );
            }

            // AccessVTU failures require independently verified reference,
            // explicit non-delivery and explicit provider non-debit confirmation.
            if ($locked->provider === 'accessvtu' && $outcome === 'failed') {
                $verificationSource = $providerDetails['verification_source'] ?? null;
                $referenceVerified = $providerDetails['reference_verified'] ?? false;
                $returnedReference = trim((string) ($providerDetails['provider_reference'] ?? ''));
                $expectedReference = trim((string) ($locked->provider_reference ?? ''));
                $providerStatus = strtolower(trim((string) ($providerDetails['provider_status'] ?? '')));

                if (
                    $verificationSource !== 'accessvtu_transaction_query'
                    || $referenceVerified !== true
                    || $expectedReference === ''
                    || $returnedReference === ''
                    || !hash_equals($expectedReference, $returnedReference)
                    || $providerStatus === ''
                    || ($providerDetails['non_delivery_confirmed'] ?? false) !== true
                    || ($providerDetails['non_debit_confirmed'] ?? false) !== true
                ) {
                    throw new RuntimeException(
                        'AccessVTU refund blocked: matching reference, confirmed non-delivery and confirmed provider non-debit evidence are all required.'
                    );
                }
            }

            // VTpass outcomes must be independently bound to the original
            // provider reference before delivery or refund can be recorded.
            if ($locked->provider === 'vtpass' && in_array($outcome, ['delivered', 'failed'], true)) {
                $verificationSource = $providerDetails['verification_source'] ?? null;
                $referenceVerified = $providerDetails['reference_verified'] ?? false;
                $returnedReference = trim((string) ($providerDetails['provider_reference'] ?? ''));
                $expectedReference = trim((string) ($locked->provider_reference ?? ''));
                $providerCode = trim((string) ($providerDetails['code'] ?? ''));
                $providerStatus = strtolower(trim((string) ($providerDetails['provider_status'] ?? '')));

                if (
                    $verificationSource !== 'vtpass_status_reconciliation'
                    || $referenceVerified !== true
                    || $expectedReference === ''
                    || $returnedReference === ''
                    || !hash_equals($expectedReference, $returnedReference)
                ) {
                    throw new RuntimeException(
                        'VTpass outcome blocked: the original provider reference was not independently verified.'
                    );
                }

                if (
                    $outcome === 'delivered'
                    && ($providerCode !== '000' || $providerStatus !== 'delivered')
                ) {
                    throw new RuntimeException(
                        'VTpass delivery blocked: provider did not confirm a delivered transaction.'
                    );
                }

                $confirmedFailure = $providerCode === '091'
                    || (
                        $providerCode === '016'
                        && in_array($providerStatus, ['failed', 'reversed'], true)
                    );

                if ($outcome === 'failed' && !$confirmedFailure) {
                    throw new RuntimeException(
                        'VTpass refund blocked: provider did not return a definitive failed transaction status.'
                    );
                }
            }

            $providerResponse = $this->preserveProviderResponse(
                $locked->provider_response,
                $outcome,
                $providerDetails
            );

            if ($outcome === 'delivered') {
                $locked->update([
                    'status' => 'successful',
                    'resolved_at' => now(),
                    'resolved_by' => $providerDetails['resolved_by'] ?? null,
                    'resolution_note' => $providerDetails['resolution_note']
                        ?? 'Data delivery independently confirmed.',
                    'provider_response' => $this->encodeResponse(
                        $providerResponse
                    ),
                ]);

                $locked->refresh();

                // Use only a transaction-specific amount from the original
                // AccessVTU purchase response, bound to the exact reference.
                $actualProviderCost = $this->extractVerifiedAccessVtuCost($locked);

                $this->businessFinancialService->recordSuccessful(
                    $locked,
                    [
                        'service_code' => 'data',
                        'sales_amount' => $locked->amount,
                        'provider_cost' => $actualProviderCost,
                        'agent_commission' => $locked->commission ?? 0,
                        'provider_code' => $locked->provider,
                        'provider_reference' => $locked->provider_reference,
                        'cost_source' => $actualProviderCost !== null
                            ? 'accessvtu_response_amount_ref_verified'
                            : null,
                        'currency' => 'NGN',
                        'occurred_at' => $locked->resolved_at,
                        'metadata' => [
                            'network' => $locked->network,
                            'phone_number' => $locked->phone_number,
                            'plan' => $locked->plan,
                            'provider_response' => $providerDetails,
                            'provider_cost_snapshot' => $locked->provider_cost,
                            'provider_cost_snapshot_source' => 'data_plan_provider_price',
                            'actual_provider_cost_source' => $actualProviderCost !== null
                                ? 'accessvtu_response_amount_ref_verified'
                                : null,
                        ],
                    ]
                );

                $this->treasuryAccounting->recordDelivery(
                    $locked,
                    'data',
                    $actualProviderCost !== null ? (string) $actualProviderCost : null,
                    $actualProviderCost !== null
                        ? 'accessvtu_response_amount_ref_verified'
                        : null
                );

                return $locked->fresh();
            }

            if ($outcome === 'failed') {
                // Never issue a refund unless the original customer/agent debit
                // exists and matches this exact Data transaction.
                $originalDebit = WalletTransaction::query()
                    ->where('external_reference', $locked->reference)
                    ->lockForUpdate()
                    ->first();

                $debitAmountMinor = $originalDebit
                    ? (int) round((float) $originalDebit->amount * 100)
                    : -1;
                $transactionAmountMinor = (int) round((float) $locked->amount * 100);

                if (
                    !$originalDebit
                    || (int) $originalDebit->user_id !== (int) $locked->user_id
                    || $originalDebit->type !== 'debit'
                    || $originalDebit->status !== 'successful'
                    || $originalDebit->category !== 'data_purchase'
                    || $debitAmountMinor !== $transactionAmountMinor
                ) {
                    throw new RuntimeException(
                        'Data refund blocked: the original successful wallet debit could not be verified.'
                    );
                }

                $refundAmount = round((float) $locked->amount, 2);

                if ($refundAmount <= 0) {
                    throw new RuntimeException(
                        'Invalid Data transaction refund amount.'
                    );
                }

                $refundReference = 'DATA-REFUND-' . $locked->reference;

                if (
                    $locked->refund_reference !== null
                    && $locked->refund_reference !== $refundReference
                ) {
                    throw new RuntimeException(
                        'Data transaction has an unexpected refund reference.'
                    );
                }

                // WalletService prevents duplicate credits using this reference.
                $refundTransaction = $this->walletService->credit(
                    $locked->user,
                    $refundAmount,
                    'data_refund',
                    'Refund for confirmed failed Data transaction '
                        . $locked->reference,
                    $refundReference
                );

                $this->treasuryAccounting->recordFailureRefund(
                    $locked,
                    'data',
                    $refundTransaction
                );

                $locked->update([
                    'status' => 'reversed',
                    'refund_reference' => $refundReference,
                    'resolved_at' => now(),
                    'resolved_by' => $providerDetails['resolved_by'] ?? null,
                    'resolution_note' => $providerDetails['resolution_note']
                        ?? 'Automatically refunded after confirmed provider failure.',
                    'provider_response' => $this->encodeResponse(
                        $providerResponse
                    ),
                ]);

                // Release AccessVTU provider funds only after the customer/agent
                // refund and treasury failure posting have both succeeded.
                // This runs in the same database transaction, so any failure
                // rolls back the refund, accounting and reservation update.
                if ($locked->provider === 'accessvtu') {
                    $this->providerFundReservation->releaseAfterVerifiedFailure(
                        $locked->id,
                        $providerDetails ?? [],
                        $providerDetails['resolution_note']
                            ?? 'Released after verified AccessVTU non-delivery, non-debit, refund and treasury posting.'
                    );
                }

                return $locked->fresh();
            }

            // Pending and unknown outcomes never trigger refunds or earnings.
            $locked->update([
                'status' => 'pending',
                'provider_response' => $this->encodeResponse(
                    $providerResponse
                ),
            ]);

            return $locked->fresh();
        }, 5);
    }

    /**
     * Extract an actual AccessVTU debit only when the original purchase
     * response contains a valid amount and its exact transaction reference.
     */
    private function extractVerifiedAccessVtuCost(DataTransaction $transaction): ?float
    {
        if (strtolower((string) $transaction->provider) !== 'accessvtu') {
            return null;
        }

        // Prefer the complete original purchase response preserved in the
        // outbox. Fall back to the transaction field for legacy purchases.
        $stored = \App\Models\DataPurchaseOutbox::query()
            ->where('data_transaction_id', $transaction->getKey())
            ->where('provider', 'accessvtu')
            ->value('provider_response');

        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }

        if (!is_array($stored)) {
            $stored = $transaction->provider_response;

            if (is_string($stored)) {
                $stored = json_decode($stored, true);
            }
        }

        // Only the original purchase response can establish the debit.
        $body = is_array($stored) ? ($stored['response'] ?? null) : null;

        if (is_string($body)) {
            $body = json_decode($body, true);
        }

        if (!is_array($body)) {
            return null;
        }

        $expectedReference = trim((string) ($transaction->provider_reference ?? ''));

        if ($expectedReference === '') {
            return null;
        }

        $references = [
            data_get($body, 'request-id'),
            data_get($body, 'reference'),
            data_get($body, 'data.request-id'),
            data_get($body, 'data.reference'),
            data_get($body, 'transaction.request-id'),
            data_get($body, 'transaction.reference'),
        ];

        $matched = false;

        foreach ($references as $reference) {
            if (
                is_string($reference)
                && trim($reference) !== ''
                && hash_equals($expectedReference, trim($reference))
            ) {
                $matched = true;
                break;
            }
        }

        if (!$matched) {
            return null;
        }

        // AccessVTU documents amount alongside old_balance and new_balance.
        // Require the amount to equal the actual wallet balance decrease.
        $toMinorUnits = static function ($value): ?int {
            if (
                (!is_string($value) && !is_int($value) && !is_float($value))
                || !is_numeric($value)
            ) {
                return null;
            }

            $numeric = (float) $value;

            if (!is_finite($numeric) || $numeric < 0) {
                return null;
            }

            $minor = round($numeric * 100);

            if (abs(($numeric * 100) - $minor) > 0.00001) {
                return null;
            }

            return (int) $minor;
        };

        $amount = $toMinorUnits(data_get($body, 'amount'));
        $oldBalance = $toMinorUnits(data_get($body, 'old_balance'));
        $newBalance = $toMinorUnits(data_get($body, 'new_balance'));

        if (
            $amount === null
            || $oldBalance === null
            || $newBalance === null
            || $amount <= 0
            || $oldBalance <= $newBalance
            || ($oldBalance - $newBalance) !== $amount
        ) {
            return null;
        }

        return round($amount / 100, 2);
    }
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

        $verification = [
            'verification_source' =>
                $providerDetails['verification_source']
                ?? 'trusted_confirmation',
            'verified_outcome' => $outcome,
            'verified_at' => now()->toIso8601String(),
            'provider_details' => $providerDetails,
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

        // Retain a bounded history in the transaction response column.
        $response['verification'] = $verification;
        $response['verification_history'] = array_slice($history, -10);
        $response['status_check_history'] = array_slice(
            $response['status_check_history'] ?? [],
            -10
        );
        $response['adapter_classification_unverified'] = $outcome;

        return $response;
    }

    private function encodeResponse(array $response): string
    {
        $encoded = json_encode(
            $response,
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE |
            JSON_THROW_ON_ERROR
        );

        // Stay safely below MySQL TEXT's 65,535-byte maximum.
        if (strlen($encoded) > 60000) {
            throw new RuntimeException(
                'Provider response exceeds the safe storage limit. Transaction response was not updated.'
            );
        }

        return $encoded;
    }
}
