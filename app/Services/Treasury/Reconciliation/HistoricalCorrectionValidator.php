<?php

namespace App\Services\Treasury\Reconciliation;

use App\Models\AirtimeTransaction;
use App\Models\HistoricalReconciliationItem;
use App\Models\WalletFunding;
use App\Models\WalletTransfer;
use App\Models\WalletTransaction;
use App\Models\TreasuryFinancialEvent;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HistoricalCorrectionValidator
{
    public function validate(HistoricalReconciliationItem $item): array
    {
        return DB::transaction(function () use ($item) {
            $item = HistoricalReconciliationItem::query()
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            if (!in_array($item->status, ['pending', 'validated'], true)) {
                throw new RuntimeException(
                    'Only pending correction items can be validated.'
                );
            }

            $result = [
                'valid' => false,
                'checks' => [],
                'errors' => [],
                'checked_at' => now()->toISOString(),
            ];

            try {
                $source = $this->resolveSource($item);
                $result['checks']['source_exists'] = true;

                $snapshot = $item->proposed_snapshot ?? [];

                if (!is_array($snapshot) || empty($item->snapshot_hash)) {
                    throw new RuntimeException(
                        'The correction snapshot or its integrity hash is missing.'
                    );
                }

                $encodedSnapshot = json_encode(
                    $snapshot,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                );

                $calculatedHash = hash('sha256', $encodedSnapshot);

                if (!hash_equals((string) $item->snapshot_hash, $calculatedHash)) {
                    throw new RuntimeException(
                        'The correction snapshot has changed since it was prepared.'
                    );
                }

                $result['checks']['snapshot_integrity'] = true;

                $sourceSnapshot = $snapshot['source'] ?? [];

                if (!is_array($sourceSnapshot)) {
                    throw new RuntimeException('The source snapshot is invalid.');
                }

                if (
                    isset($snapshot['source_updated_at'])
                    && $source->updated_at?->toISOString() !== $snapshot['source_updated_at']
                ) {
                    throw new RuntimeException(
                        'The source record changed after the correction was prepared.'
                    );
                }

                $this->validateSnapshotIdentity($item, $source, $sourceSnapshot);
                $result['checks']['source_unchanged'] = true;

                $this->validateSource($item, $source, $sourceSnapshot);
                $result['checks']['source_details_match'] = true;

                $eventExists = TreasuryFinancialEvent::query()
                    ->where('event_type', $item->financial_event_type)
                    ->where('event_reference', $item->financial_event_reference)
                    ->exists();

                if ($eventExists) {
                    throw new RuntimeException(
                        'The accounting event already exists. Do not recreate it.'
                    );
                }

                $result['checks']['event_not_already_recorded'] = true;
                $result['valid'] = true;
            } catch (\Throwable $exception) {
                $result['errors'][] = (
                    $exception instanceof RuntimeException
                    && ! $exception instanceof \Illuminate\Database\QueryException
                    && ! $exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                )
                    ? $exception->getMessage()
                    : 'Validation could not be completed because of an internal error. Please contact technical support.';
            }

            $item->forceFill([
                'validation_status' => $result['valid'] ? 'valid' : 'invalid',
                'validation_result' => $result,
                'validated_at' => now(),
            ])->save();

            return $result;
        }, 3);
    }

    private function resolveSource(HistoricalReconciliationItem $item)
    {
        $models = [
            WalletFunding::class,
            WalletTransfer::class,
            AirtimeTransaction::class,
        ];

        if (!in_array($item->source_type, $models, true)) {
            throw new RuntimeException(
                'Unsupported historical correction source.'
            );
        }

        return $item->source_type::query()->findOrFail($item->source_id);
    }

    private function validateSnapshotIdentity(
        HistoricalReconciliationItem $item,
        $source,
        array $snapshot
    ): void {
        if (
            (int) $source->getKey() !== (int) $item->source_id
            || $source::class !== $item->source_type
        ) {
            throw new RuntimeException(
                'The live source identity does not match the correction item.'
            );
        }

        if (
            isset($snapshot['id'])
            && (int) $snapshot['id'] !== (int) $source->getKey()
        ) {
            throw new RuntimeException(
                'The source ID in the snapshot does not match the live record.'
            );
        }

        foreach (['user_id', 'reference', 'status', 'provider', 'currency'] as $field) {
            if (
                array_key_exists($field, $snapshot)
                && (string) $snapshot[$field] !== (string) $source->getAttribute($field)
            ) {
                throw new RuntimeException(
                    "The source {$field} changed after the correction was prepared."
                );
            }
        }

        foreach (['amount', 'charged_amount'] as $field) {
            if (
                array_key_exists($field, $snapshot)
                && $snapshot[$field] !== null
                && $source->getAttribute($field) !== null
                && bccomp(
                    (string) $snapshot[$field],
                    (string) $source->getAttribute($field),
                    2
                ) !== 0
            ) {
                throw new RuntimeException(
                    "The source {$field} changed after the correction was prepared."
                );
            }
        }
    }

    private function validateSource(
        HistoricalReconciliationItem $item,
        $source,
        array $snapshot
    ): void {
        if ($source instanceof WalletFunding) {
            $this->validateFunding($source, $item);
            return;
        }

        if ($source instanceof WalletTransfer) {
            $this->validateTransfer($source, $item);
            return;
        }

        if ($source instanceof AirtimeTransaction) {
            $this->validateAirtime($source, $item);
            return;
        }

        throw new RuntimeException('Unsupported correction source type.');
    }

    private function validateFunding(
        WalletFunding $funding,
        HistoricalReconciliationItem $item
    ): void {
        if (
            $funding->status !== 'successful'
            || strtolower((string) $funding->provider) !== 'paystack'
            || strtoupper((string) $funding->currency) !== 'NGN'
            || bccomp(
                (string) $funding->amount,
                (string) $item->proposed_amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'Paystack funding status, provider, currency or amount does not match.'
            );
        }

        $metadata = $funding->metadata;

        if (is_string($metadata)) {
            $metadata = json_decode($metadata, true);
        } elseif (is_object($metadata)) {
            $metadata = (array) $metadata;
        }

        $verifiedTransactionId = is_array($metadata)
            ? data_get($metadata, 'verification.id')
            : null;

        if (
            !is_scalar($verifiedTransactionId)
            || trim((string) $verifiedTransactionId) === ''
        ) {
            throw new RuntimeException(
                'The Paystack funding record has no verified transaction ID in its metadata.'
            );
        }

        $transaction = WalletTransaction::query()
            ->where('user_id', $funding->user_id)
            ->where('wallet_id', $funding->wallet_id)
            ->where('category', 'wallet_funding')
            ->where('type', 'credit')
            ->where('status', 'successful')
            ->where('external_reference', (string) $verifiedTransactionId)
            ->first();

        if (!$transaction) {
            throw new RuntimeException(
                'The matching successful wallet funding credit was not found using the verified Paystack transaction ID.'
            );
        }

        if (
            bccomp(
                (string) $transaction->amount,
                (string) $funding->amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'The wallet funding credit amount does not match the funding record.'
            );
        }
    }

    private function validateTransfer(
        WalletTransfer $transfer,
        HistoricalReconciliationItem $item
    ): void {
        if (
            $transfer->status !== 'completed'
            || bccomp(
                (string) $transfer->amount,
                (string) $item->proposed_amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'Wallet transfer status or amount does not match.'
            );
        }

        $debit = WalletTransaction::query()
            ->where('external_reference', $transfer->reference . '-DEBIT')
            ->first();

        $credit = WalletTransaction::query()
            ->where('external_reference', $transfer->reference . '-CREDIT')
            ->first();

        if (
            !$debit || !$credit
            || $debit->type !== 'debit'
            || $credit->type !== 'credit'
            || $debit->category !== 'wallet_transfer'
            || $credit->category !== 'wallet_transfer'
            || $debit->status !== 'successful'
            || $credit->status !== 'successful'
            || (int) $debit->user_id !== (int) $transfer->sender_user_id
            || (int) $credit->user_id !== (int) $transfer->recipient_user_id
            || (int) $debit->wallet_id !== (int) $transfer->sender_wallet_id
            || (int) $credit->wallet_id !== (int) $transfer->recipient_wallet_id
            || bccomp((string) $debit->amount, (string) $transfer->amount, 2) !== 0
            || bccomp((string) $credit->amount, (string) $transfer->amount, 2) !== 0
        ) {
            throw new RuntimeException(
                'The completed transfer does not have matching successful debit and credit records with the correct wallet and user ownership.'
            );
        }
    }

    private function validateAirtime(
        AirtimeTransaction $airtime,
        HistoricalReconciliationItem $item
    ): void {
        if (
            !in_array($airtime->status, ['failed', 'reversed'], true)
            || bccomp(
                (string) ($airtime->charged_amount ?? $airtime->amount),
                (string) $item->proposed_amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'Airtime transaction is not a matching failed or reversed transaction.'
            );
        }

        $evidence = $this->classifyAirtimeFailure($airtime);

        if ($evidence === null) {
            throw new RuntimeException(
                'Airtime non-delivery is not sufficiently established by the available provider or resolution evidence. Manual review is required.'
            );
        }

        $debitReference = (string) $airtime->reference;
        $refundReference = (string) $airtime->refund_reference;

        if ($debitReference === '' || $refundReference === '') {
            throw new RuntimeException(
                'The Airtime record is missing its debit or recorded refund reference.'
            );
        }

        $debit = WalletTransaction::query()
            ->where('user_id', $airtime->user_id)
            ->where('type', 'debit')
            ->where('category', 'airtime')
            ->where('status', 'successful')
            ->where('external_reference', $debitReference)
            ->first();

        $refund = WalletTransaction::query()
            ->where('user_id', $airtime->user_id)
            ->where('type', 'credit')
            ->where('category', 'airtime_refund')
            ->where('status', 'successful')
            ->where('external_reference', $refundReference)
            ->first();

        if (
            !$debit || !$refund
            || (int) $debit->wallet_id !== (int) $refund->wallet_id
            || (int) $debit->user_id !== (int) $airtime->user_id
            || (int) $refund->user_id !== (int) $airtime->user_id
            || bccomp(
                (string) $debit->amount,
                (string) $item->proposed_amount,
                2
            ) !== 0
            || bccomp(
                (string) $refund->amount,
                (string) $item->proposed_amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'The Airtime transaction is missing matching successful debit and refund records with consistent wallet ownership and amounts.'
            );
        }
    }

    private function classifyAirtimeFailure(
        AirtimeTransaction $airtime
    ): ?string {
        $response = $airtime->provider_response;

        if (is_string($response)) {
            $response = json_decode($response, true);
        } elseif (is_object($response)) {
            $response = (array) $response;
        }

        if (!is_array($response)) {
            $response = [];
        }

        $verificationRecords = [];

        if (
            isset($response['verified_outcome'])
            && isset($response['verification_source'])
        ) {
            $verificationRecords[] = $response;
        }

        if (isset($response['verification']) && is_array($response['verification'])) {
            $verificationRecords[] = $response['verification'];
        }

        if (isset($response['verification_history']) && is_array($response['verification_history'])) {
            foreach ($response['verification_history'] as $record) {
                if (is_array($record)) {
                    $verificationRecords[] = $record;
                }
            }
        }

        foreach ($verificationRecords as $record) {
            if (
                ($record['verified_outcome'] ?? null) === 'failed'
                && in_array(
                    $record['verification_source'] ?? null,
                    [
                        'explicit_provider_failure_status',
                        'trusted_confirmation',
                        'initial_provider_response',
                    ],
                    true
                )
            ) {
                return 'provider_confirmed_failure';
            }
        }

        $resolution = strtolower(trim((string) $airtime->resolution_note));

        if (
            str_contains($resolution, 'before the provider request was sent')
        ) {
            return 'application_failure_before_provider_request';
        }

        $rawBody = data_get($response, 'raw.body', []);
        $bodyStatus = strtolower((string) data_get($rawBody, 'status', ''));
        $legacyStatus = strtolower((string) data_get($rawBody, 'Status', ''));

        $explicitRawFailure = $bodyStatus === 'fail';

        $resolutionConfirmsNonDelivery =
            str_contains($resolution, 'confirmed failure')
            && (
                str_contains($resolution, 'no airtime')
                || str_contains($resolution, 'did not receive')
                || str_contains($resolution, 'not receive')
                || str_contains($resolution, 'not deliver')
            );

        if ($explicitRawFailure && $resolutionConfirmsNonDelivery) {
            return 'provider_failure_with_resolution_confirmation';
        }

        return null;
    }
}
