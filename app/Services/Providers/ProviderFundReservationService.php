<?php

namespace App\Services\Providers;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ProviderFundReservationService
{
    private const BALANCE_MAX_AGE_MINUTES = 5;

    /**
     * Reserve provider funds for a pending data transaction.
     *
     * Provider row locking serializes reservations for the same provider.
     * Active and uncertain reservations both reduce available funds.
     */
    public function reserveForDataTransaction(
        int $dataTransactionId,
        string $providerCode,
        string $providerCost
    ): array {
        $providerCode = strtolower(trim($providerCode));
        $cost = $this->normaliseAmount($providerCost);

        if ($dataTransactionId < 1 || $providerCode === '') {
            throw new RuntimeException('Invalid reservation details.');
        }

        return DB::transaction(function () use (
            $dataTransactionId,
            $providerCode,
            $cost
        ): array {
            // Use the same lock order as DataTransactionProcessor:
            // transaction first, then provider.
            $transaction = DB::table('data_transactions')
                ->where('id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException('Data transaction not found.');
            }

            $provider = DB::table('api_providers')
                ->where('code', $providerCode)
                ->lockForUpdate()
                ->first();

            if (!$provider) {
                throw new RuntimeException('Provider record not found.');
            }

            if (strtolower(trim((string) $transaction->provider)) !== $providerCode) {
                throw new RuntimeException(
                    'The data transaction does not belong to this provider.'
                );
            }

            // The reservation must match the immutable purchase-cost snapshot.
            if ($transaction->provider_cost === null) {
                throw new RuntimeException(
                    'The data transaction has no saved provider cost.'
                );
            }

            $transactionCost = $this->normaliseAmount(
                (string) $transaction->provider_cost
            );

            if (
                BigDecimal::of($cost)->compareTo(
                    BigDecimal::of($transactionCost)
                ) !== 0
            ) {
                throw new RuntimeException(
                    'Reservation amount does not match the transaction provider-cost snapshot.'
                );
            }

            // Idempotency: never reserve the same transaction twice.
            $existing = DB::table('provider_fund_reservations')
                ->where('data_transaction_id', $dataTransactionId)
                ->first();

            if ($existing) {
                if (
                    (int) $existing->api_provider_id !== (int) $provider->id
                    || BigDecimal::of((string) $existing->reserved_amount)
                        ->compareTo(BigDecimal::of($cost)) !== 0
                ) {
                    throw new RuntimeException(
                        'An existing reservation has different provider or amount details.'
                    );
                }

                if (in_array($existing->status, ['active', 'uncertain'], true)) {
                    return $this->reservationResult($existing, true);
                }

                throw new RuntimeException(
                    'This data transaction already has a resolved reservation.'
                );
            }

            if ($transaction->status !== 'pending') {
                throw new RuntimeException(
                    'Only pending data transactions can reserve provider funds.'
                );
            }

            if (
                $provider->balance_status !== 'verified'
                || $provider->balance_currency !== 'NGN'
                || $provider->wallet_balance === null
                || $provider->last_balance_check_at === null
            ) {
                throw new RuntimeException(
                    'Provider balance is not currently verified in NGN.'
                );
            }

            $now = now();
            $lastCheck = Carbon::parse($provider->last_balance_check_at);
            $minimumTime = $now->copy()->subMinutes(
                self::BALANCE_MAX_AGE_MINUTES
            );

            if (
                $lastCheck->greaterThan($now)
                || $lastCheck->lessThan($minimumTime)
            ) {
                throw new RuntimeException(
                    'Provider balance verification is stale. Refresh it before reserving funds.'
                );
            }

            $snapshot = DB::table('provider_balance_snapshots')
                ->where('api_provider_id', $provider->id)
                ->where('verification_status', 'verified')
                ->where('balance_source', 'api')
                ->where('currency', 'NGN')
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            if (!$snapshot || $snapshot->wallet_balance === null) {
                throw new RuntimeException(
                    'No verified API balance snapshot is available.'
                );
            }

            $snapshotTime = Carbon::parse($snapshot->recorded_at);

            if (
                $snapshotTime->greaterThan($now)
                || $snapshotTime->lessThan($minimumTime)
                || abs($snapshotTime->getTimestamp() - $lastCheck->getTimestamp()) > 1
            ) {
                throw new RuntimeException(
                    'The latest provider balance snapshot is stale or inconsistent.'
                );
            }

            $verifiedBalance = BigDecimal::of(
                (string) $snapshot->wallet_balance
            )->toScale(2, RoundingMode::UNNECESSARY);

            $providerBalance = BigDecimal::of(
                (string) $provider->wallet_balance
            )->toScale(2, RoundingMode::UNNECESSARY);

            if ($verifiedBalance->compareTo($providerBalance) !== 0) {
                throw new RuntimeException(
                    'Provider balance does not match its latest verified snapshot.'
                );
            }

            // Active and uncertain reservations always reduce availability.
            // Consumed reservations remain deducted until a strictly newer
            // verified balance snapshot can reflect their provider debit.
            $reservedTotal = DB::selectOne(
                "SELECT COALESCE(SUM(reserved_amount), 0.00) AS total
                 FROM provider_fund_reservations
                 WHERE api_provider_id = ?
                   AND (
                       status IN ('active', 'uncertain')
                       OR (
                           status = 'consumed'
                           AND consumed_at > ?
                       )
                   )",
                [$provider->id, $snapshot->recorded_at]
            );

            $alreadyReserved = BigDecimal::of(
                (string) ($reservedTotal->total ?? '0.00')
            )->toScale(2, RoundingMode::UNNECESSARY);

            $alreadyReserved = $alreadyReserved
                ->plus($this->voucherReservedTotal(
                    (int) $provider->id,
                    (string) $snapshot->recorded_at
                ))
                ->toScale(2, RoundingMode::UNNECESSARY);

            $available = $verifiedBalance->minus($alreadyReserved);

            if ($available->compareTo(BigDecimal::of($cost)) < 0) {
                throw new RuntimeException(
                    'Insufficient available provider funds after existing reservations.'
                );
            }

            $reservationId = DB::table('provider_fund_reservations')
                ->insertGetId([
                    'api_provider_id' => $provider->id,
                    'data_transaction_id' => $transaction->id,
                    'balance_snapshot_id' => $snapshot->id,
                    'reserved_amount' => $cost,
                    'currency' => 'NGN',
                    'status' => 'active',
                    'provider_reference' => null,
                    'reserved_at' => $now,
                    'released_at' => null,
                    'consumed_at' => null,
                    'resolution_note' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            $reservation = DB::table('provider_fund_reservations')
                ->where('id', $reservationId)
                ->first();

            return $this->reservationResult($reservation, false);
        }, 3);
    }

    /**
     * Mark a reservation uncertain when a provider request may have been submitted.
     */
    public function markUncertain(
        int $dataTransactionId,
        ?string $providerReference = null,
        ?string $note = null
    ): array {
        return DB::transaction(function () use ($dataTransactionId, $providerReference, $note) {
            $transaction = DB::table('data_transactions')
                ->where('id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException('Data transaction was not found.');
            }

            $reservation = DB::table('provider_fund_reservations')
                ->where('data_transaction_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Provider fund reservation was not found.');
            }

            if (!in_array($reservation->status, ['active', 'uncertain'], true)) {
                throw new RuntimeException(
                    'Only active or uncertain reservations can be marked uncertain.'
                );
            }

            $reused = $reservation->status === 'uncertain';
            $updates = ['status' => 'uncertain', 'updated_at' => now()];

            if ($providerReference !== null && trim($providerReference) !== '') {
                $updates['provider_reference'] = substr(trim($providerReference), 0, 255);
            }

            if ($note !== null && trim($note) !== '') {
                $updates['resolution_note'] = substr(trim($note), 0, 2000);
            }

            DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update($updates);

            $updated = DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, $reused);
        }, 3);
    }

    /**
     * Consume a reservation only after delivery has been independently confirmed.
     */
    public function markConsumed(
        int $dataTransactionId,
        ?string $providerReference = null,
        ?string $note = null
    ): array {
        return DB::transaction(function () use ($dataTransactionId, $providerReference, $note) {
            $transaction = DB::table('data_transactions')
                ->where('id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException('Data transaction was not found.');
            }

            $reservation = DB::table('provider_fund_reservations')
                ->where('data_transaction_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Provider fund reservation was not found.');
            }

            if ($reservation->status === 'consumed') {
                return $this->reservationResult($reservation, true);
            }

            if (!in_array($reservation->status, ['active', 'uncertain'], true)) {
                throw new RuntimeException(
                    'Only active or uncertain reservations can be consumed.'
                );
            }

            $updates = [
                'status' => 'consumed',
                'consumed_at' => now(),
                'updated_at' => now(),
            ];

            if ($providerReference !== null && trim($providerReference) !== '') {
                $updates['provider_reference'] = substr(trim($providerReference), 0, 255);
            }

            if ($note !== null && trim($note) !== '') {
                $updates['resolution_note'] = substr(trim($note), 0, 2000);
            }

            DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update($updates);

            $updated = DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, false);
        }, 3);
    }

    /**
     * Verify that a queued purchase remains fully backed by a fresh
     * AccessVTU NGN balance before its first provider submission.
     */
    /**
     * Verify provider funds and claim the outbox atomically.
     * The provider lock serializes this claim against new reservations.
     */
    public function claimForSubmission(int $dataTransactionId): array
    {
        return DB::transaction(function () use ($dataTransactionId): array {
            $transaction = DB::table('data_transactions')
                ->where('id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (
                !$transaction
                || strtolower(trim((string) $transaction->provider)) !== 'accessvtu'
                || $transaction->status !== 'pending'
            ) {
                throw new RuntimeException(
                    'The AccessVTU transaction is missing, not pending, or belongs to another provider.'
                );
            }

            $provider = DB::table('api_providers')
                ->where('code', 'accessvtu')
                ->lockForUpdate()
                ->first();

            if (!$provider) {
                throw new RuntimeException('AccessVTU provider record was not found.');
            }

            $outbox = DB::table('data_purchase_outbox')
                ->where('data_transaction_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (
                !$outbox
                || $outbox->provider !== 'accessvtu'
                || $outbox->status !== 'ready'
                || $outbox->submission_started_at !== null
            ) {
                throw new RuntimeException(
                    'The purchase instruction is not eligible for first-time submission.'
                );
            }

            $reservation = DB::table('provider_fund_reservations')
                ->where('data_transaction_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (
                !$reservation
                || (int) $reservation->api_provider_id !== (int) $provider->id
                || !in_array($reservation->status, ['active', 'uncertain'], true)
                || $reservation->currency !== 'NGN'
                || $transaction->provider_cost === null
                || BigDecimal::of((string) $reservation->reserved_amount)
                    ->compareTo(BigDecimal::of(
                        $this->normaliseAmount((string) $transaction->provider_cost)
                    )) !== 0
            ) {
                throw new RuntimeException(
                    'The purchase does not have a valid matching provider-fund reservation.'
                );
            }

            if (
                $provider->balance_status !== 'verified'
                || $provider->balance_currency !== 'NGN'
                || $provider->wallet_balance === null
                || $provider->last_balance_check_at === null
            ) {
                throw new RuntimeException(
                    'The latest AccessVTU wallet balance is not verified in NGN.'
                );
            }

            $now = now();
            $lastCheck = Carbon::parse($provider->last_balance_check_at);
            $minimumTime = $now->copy()->subMinutes(self::BALANCE_MAX_AGE_MINUTES);

            if ($lastCheck->greaterThan($now) || $lastCheck->lessThan($minimumTime)) {
                throw new RuntimeException('The refreshed AccessVTU balance is stale.');
            }

            $snapshot = DB::table('provider_balance_snapshots')
                ->where('api_provider_id', $provider->id)
                ->where('verification_status', 'verified')
                ->where('balance_source', 'api')
                ->where('currency', 'NGN')
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            if (!$snapshot || $snapshot->wallet_balance === null) {
                throw new RuntimeException('No verified AccessVTU API balance snapshot exists.');
            }

            $snapshotTime = Carbon::parse($snapshot->recorded_at);

            if (
                $snapshotTime->greaterThan($now)
                || $snapshotTime->lessThan($minimumTime)
                || abs($snapshotTime->getTimestamp() - $lastCheck->getTimestamp()) > 1
            ) {
                throw new RuntimeException(
                    'The latest AccessVTU balance snapshot is stale or inconsistent.'
                );
            }

            $balance = BigDecimal::of((string) $snapshot->wallet_balance)
                ->toScale(2, RoundingMode::UNNECESSARY);

            if (
                $balance->compareTo(
                    BigDecimal::of((string) $provider->wallet_balance)
                        ->toScale(2, RoundingMode::UNNECESSARY)
                ) !== 0
            ) {
                throw new RuntimeException(
                    'AccessVTU wallet balance does not match its verified snapshot.'
                );
            }

            $reservedTotal = DB::selectOne(
                "SELECT COALESCE(SUM(reserved_amount), 0.00) AS total
                 FROM provider_fund_reservations
                 WHERE api_provider_id = ?
                   AND (
                       status IN ('active', 'uncertain')
                       OR (
                           status = 'consumed'
                           AND consumed_at > ?
                       )
                   )",
                [$provider->id, $snapshot->recorded_at]
            );

            $reserved = BigDecimal::of(
                (string) ($reservedTotal->total ?? '0.00')
            )->toScale(2, RoundingMode::UNNECESSARY);

            $reserved = $reserved
                ->plus($this->voucherReservedTotal(
                    (int) $provider->id,
                    (string) $snapshot->recorded_at
                ))
                ->toScale(2, RoundingMode::UNNECESSARY);

            $available = $balance->minus($reserved);

            if ($available->compareTo(BigDecimal::zero()) < 0) {
                throw new RuntimeException(
                    'Insufficient verified AccessVTU funds for all outstanding reservations.'
                );
            }

            // Claim while the provider lock is still held. New reservations
            // will see this purchase's existing active/uncertain reservation.
            DB::table('data_purchase_outbox')
                ->where('id', $outbox->id)
                ->where('status', 'ready')
                ->update([
                    'status' => 'submission_unknown',
                    'attempt_count' => DB::raw('attempt_count + 1'),
                    'submission_started_at' => $now,
                    'last_error' => null,
                    'updated_at' => $now,
                ]);

            return [
                'verified' => true,
                'balance' => (string) $balance,
                'reserved' => (string) $reserved,
                'available' => (string) $available,
                'currency' => 'NGN',
                'snapshot_id' => (int) $snapshot->id,
                'data_transaction_id' => $dataTransactionId,
                'outbox_id' => (int) $outbox->id,
            ];
        }, 3);
    }

    /**
     * Release funds only when the provider request was never submitted.
     */
    public function releaseBeforeSubmission(
        int $dataTransactionId,
        string $note
    ): array {
        $note = trim($note);

        if ($note === '') {
            throw new RuntimeException('A reason is required to release a reservation.');
        }

        return DB::transaction(function () use ($dataTransactionId, $note) {
            $transaction = DB::table('data_transactions')
                ->where('id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException('Data transaction was not found.');
            }

            $reservation = DB::table('provider_fund_reservations')
                ->where('data_transaction_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Provider fund reservation was not found.');
            }

            if ($reservation->status === 'released') {
                return $this->reservationResult($reservation, true);
            }

            if ($reservation->status !== 'active') {
                throw new RuntimeException(
                    'Only an active reservation can be released before provider submission.'
                );
            }

            // Never release funds if provider submission or financial processing
            // may already have started. These checks are enforced here as well
            // as by individual callers.
            if (
                trim((string) $transaction->provider_reference) !== ''
                || trim((string) $transaction->refund_reference) !== ''
            ) {
                throw new RuntimeException(
                    'Reservation cannot be released because a provider or refund reference exists.'
                );
            }

            $outboxExists = DB::table('data_purchase_outbox')
                ->where(function ($query) use ($transaction) {
                    $query->where('data_transaction_id', $transaction->id)
                        ->orWhere('reference', $transaction->reference);
                })
                ->exists();

            $walletDebitExists = DB::table('wallet_transactions')
                ->where(function ($query) use ($transaction) {
                    $query->where('external_reference', $transaction->reference)
                        ->orWhere('reference', $transaction->reference);
                })
                ->exists();

            $treasuryRecordExists = DB::table('treasury_service_transactions')
                ->where('source_type', \App\Models\DataTransaction::class)
                ->where('source_id', $transaction->id)
                ->exists();

            $journalEntryExists = DB::table('journal_entries')
                ->where(function ($query) use ($transaction) {
                    $query->where(function ($sourceQuery) use ($transaction) {
                        $sourceQuery
                            ->where('source_type', \App\Models\DataTransaction::class)
                            ->where('source_id', $transaction->id);
                    })->orWhere(
                        'reference',
                        'SERVICE-PURCHASE-DATA-' . $transaction->id
                    );
                })
                ->exists();

            if (
                $outboxExists
                || $walletDebitExists
                || $treasuryRecordExists
                || $journalEntryExists
            ) {
                throw new RuntimeException(
                    'Reservation cannot be released because a purchase instruction or financial record exists.'
                );
            }

            DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'resolution_note' => substr($note, 0, 2000),
                    'updated_at' => now(),
                ]);

            $updated = DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, false);
        }, 3);
    }

    /**
     * Release an uncertain AccessVTU reservation only after verified non-delivery,
     * confirmed absence of provider debit, customer refund and treasury posting.
     */
    public function releaseAfterVerifiedFailure(
        int $dataTransactionId,
        array $evidence,
        string $note
    ): array {
        $note = trim($note);

        if ($note === '') {
            throw new RuntimeException('A reason is required to release a failed reservation.');
        }

        return DB::transaction(function () use ($dataTransactionId, $evidence, $note) {
            $transaction = DB::table('data_transactions')
                ->where('id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException('Data transaction was not found.');
            }

            if (
                strtolower(trim((string) $transaction->provider)) !== 'accessvtu'
                || $transaction->status !== 'reversed'
                || trim((string) $transaction->refund_reference) === ''
            ) {
                throw new RuntimeException(
                    'Reservation release requires a reversed AccessVTU transaction with a recorded refund.'
                );
            }

            $expectedReference = trim((string) $transaction->provider_reference);
            $returnedReference = trim((string) ($evidence['provider_reference'] ?? ''));

            if (
                ($evidence['verification_source'] ?? null) !== 'accessvtu_transaction_query'
                || ($evidence['reference_verified'] ?? false) !== true
                || $expectedReference === ''
                || $returnedReference === ''
                || !hash_equals($expectedReference, $returnedReference)
                || ($evidence['non_delivery_confirmed'] ?? false) !== true
                || ($evidence['non_debit_confirmed'] ?? false) !== true
            ) {
                throw new RuntimeException(
                    'AccessVTU reservation release blocked: verified non-delivery and non-debit evidence is required.'
                );
            }

            $reservation = DB::table('provider_fund_reservations')
                ->where('data_transaction_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Provider fund reservation was not found.');
            }

            if ($reservation->status === 'released') {
                return $this->reservationResult($reservation, true);
            }

            if ($reservation->status !== 'uncertain') {
                throw new RuntimeException(
                    'Only an uncertain submitted reservation can be released after verified failure.'
                );
            }

            $refund = DB::table('wallet_transactions')
                ->where('external_reference', $transaction->refund_reference)
                ->lockForUpdate()
                ->first();

            if (
                !$refund
                || (int) $refund->user_id !== (int) $transaction->user_id
                || $refund->type !== 'credit'
                || $refund->status !== 'successful'
                || $refund->category !== 'data_refund'
                || BigDecimal::of((string) $refund->amount)->compareTo(
                    BigDecimal::of((string) $transaction->amount)
                ) !== 0
            ) {
                throw new RuntimeException(
                    'Reservation release blocked: the matching successful customer/agent refund was not found.'
                );
            }

            $treasury = DB::table('treasury_service_transactions')
                ->where('source_type', \App\Models\DataTransaction::class)
                ->where('source_id', $dataTransactionId)
                ->lockForUpdate()
                ->first();

            if (
                !$treasury
                || $treasury->delivery_status !== 'failed'
                || $treasury->accounting_status !== 'posted'
                || empty($treasury->failure_journal_id)
            ) {
                throw new RuntimeException(
                    'Reservation release blocked: the treasury failure refund is not fully posted.'
                );
            }

            DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'resolution_note' => substr($note, 0, 2000),
                    'updated_at' => now(),
                ]);

            $updated = DB::table('provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, false);
        }, 3);
    }

    /**
     * Normalise monetary input without converting through a float.
     */
    /**
     * Include voucher reservations in the shared provider-fund calculation.
     * The table guard preserves customer purchases before voucher migrations
     * have been deployed.
     */
    private function voucherReservedTotal(
        int $providerId,
        string $snapshotRecordedAt
    ): BigDecimal {
        if (!Schema::hasTable('data_voucher_provider_fund_reservations')) {
            return BigDecimal::zero()->toScale(2, RoundingMode::UNNECESSARY);
        }

        $total = DB::selectOne(
            "SELECT COALESCE(SUM(reserved_amount), 0.00) AS total
             FROM data_voucher_provider_fund_reservations
             WHERE api_provider_id = ?
               AND (
                   status IN ('active', 'uncertain')
                   OR (
                       status = 'consumed'
                       AND consumed_at > ?
                   )
               )",
            [$providerId, $snapshotRecordedAt]
        );

        return BigDecimal::of((string) ($total->total ?? '0.00'))
            ->toScale(2, RoundingMode::UNNECESSARY);
    }

    private function normaliseAmount(string $amount): string
    {
        $amount = trim($amount);

        if (!preg_match('/^\d{1,18}(?:\.\d{1,2})?$/', $amount)) {
            throw new RuntimeException(
                'Provider cost must be a valid positive amount with at most two decimal places.'
            );
        }

        $decimal = BigDecimal::of($amount)
            ->toScale(2, RoundingMode::UNNECESSARY);

        if ($decimal->compareTo(BigDecimal::zero()) <= 0) {
            throw new RuntimeException('Provider cost must be greater than zero.');
        }

        return (string) $decimal;
    }

    /**
     * Return a consistent reservation response.
     */
    private function reservationResult(object $reservation, bool $reused): array
    {
        return [
            'reserved' => true,
            'reused_existing' => $reused,
            'reservation_id' => (int) $reservation->id,
            'data_transaction_id' => (int) $reservation->data_transaction_id,
            'provider_id' => (int) $reservation->api_provider_id,
            'balance_snapshot_id' => (int) $reservation->balance_snapshot_id,
            'amount' => (string) $reservation->reserved_amount,
            'currency' => $reservation->currency,
            'status' => $reservation->status,
        ];
    }
}
