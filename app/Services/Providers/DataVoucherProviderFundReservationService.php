<?php

namespace App\Services\Providers;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DataVoucherProviderFundReservationService
{
    private const BALANCE_MAX_AGE_MINUTES = 5;

    /**
     * Reserve AccessVTU funds for a queued public voucher redemption.
     */
    public function reserveForRedemption(int $redemptionId): array
    {
        if ($redemptionId < 1) {
            throw new RuntimeException('Invalid voucher redemption ID.');
        }

        return DB::transaction(function () use ($redemptionId): array {
            // Lock the redemption first, then the provider.
            $redemption = DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$redemption) {
                throw new RuntimeException('Voucher redemption was not found.');
            }

            $provider = DB::table('api_providers')
                ->where('code', 'accessvtu')
                ->lockForUpdate()
                ->first();

            if (!$provider) {
                throw new RuntimeException('AccessVTU provider record was not found.');
            }

            if (
                $redemption->currency !== 'NGN'
                || $redemption->provider_variation_id === null
                || (int) $redemption->provider_variation_id < 1
                || $redemption->provider_cost === null
            ) {
                throw new RuntimeException(
                    'Voucher redemption does not contain a valid AccessVTU NGN cost snapshot.'
                );
            }

            $cost = $this->normaliseAmount((string) $redemption->provider_cost);

            // Idempotency: one reservation per redemption.
            $existing = DB::table('data_voucher_provider_fund_reservations')
                ->where('data_voucher_redemption_id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (
                    (int) $existing->api_provider_id !== (int) $provider->id
                    || $existing->currency !== 'NGN'
                    || BigDecimal::of((string) $existing->reserved_amount)
                        ->compareTo(BigDecimal::of($cost)) !== 0
                ) {
                    throw new RuntimeException(
                        'Existing voucher reservation has inconsistent provider or amount details.'
                    );
                }

                if (in_array($existing->status, ['active', 'uncertain'], true)) {
                    return $this->reservationResult($existing, true);
                }

                throw new RuntimeException(
                    'This voucher redemption already has a resolved provider reservation.'
                );
            }

            if ($redemption->status !== 'queued') {
                throw new RuntimeException(
                    'Only queued voucher redemptions can reserve provider funds.'
                );
            }

            if (
                $provider->balance_status !== 'verified'
                || $provider->balance_currency !== 'NGN'
                || $provider->wallet_balance === null
                || $provider->last_balance_check_at === null
            ) {
                throw new RuntimeException(
                    'AccessVTU balance is not currently verified in NGN.'
                );
            }

            $now = now();
            $lastCheck = Carbon::parse($provider->last_balance_check_at);
            $minimumTime = $now->copy()->subMinutes(self::BALANCE_MAX_AGE_MINUTES);

            if ($lastCheck->greaterThan($now) || $lastCheck->lessThan($minimumTime)) {
                throw new RuntimeException(
                    'AccessVTU balance verification is stale. Refresh it before reserving funds.'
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
                    'No verified AccessVTU API balance snapshot is available.'
                );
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

            $providerBalance = BigDecimal::of((string) $provider->wallet_balance)
                ->toScale(2, RoundingMode::UNNECESSARY);

            if ($balance->compareTo($providerBalance) !== 0) {
                throw new RuntimeException(
                    'AccessVTU wallet balance does not match its verified snapshot.'
                );
            }

            // Customer and voucher reservations share the same provider funds.
            $customerTotal = DB::selectOne(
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

            $voucherTotal = DB::selectOne(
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
                [$provider->id, $snapshot->recorded_at]
            );

            $alreadyReserved = BigDecimal::of(
                (string) ($customerTotal->total ?? '0.00')
            )->plus(
                BigDecimal::of((string) ($voucherTotal->total ?? '0.00'))
            )->toScale(2, RoundingMode::UNNECESSARY);

            $available = $balance->minus($alreadyReserved);

            if ($available->compareTo(BigDecimal::of($cost)) < 0) {
                throw new RuntimeException(
                    'Insufficient available AccessVTU funds after customer and voucher reservations.'
                );
            }

            $reservationId = DB::table('data_voucher_provider_fund_reservations')
                ->insertGetId([
                    'api_provider_id' => $provider->id,
                    'data_voucher_redemption_id' => $redemption->id,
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

            $reservation = DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservationId)
                ->first();

            return $this->reservationResult($reservation, false);
        }, 3);
    }

    /**
     * Atomically claim a queued redemption and retain its provider funds
     * before the external provider request is made.
     */
    public function claimForSubmission(int $redemptionId): ?array
    {
        if ($redemptionId < 1) {
            throw new RuntimeException('Invalid voucher redemption ID.');
        }

        return DB::transaction(function () use ($redemptionId): ?array {
            // Keep the established lock order: redemption, then reservation.
            $redemption = DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$redemption || $redemption->status !== 'queued') {
                return null;
            }

            $provider = DB::table('api_providers')
                ->where('code', 'accessvtu')
                ->lockForUpdate()
                ->first();

            if (!$provider) {
                throw new RuntimeException(
                    'AccessVTU provider record was not found during submission claim.'
                );
            }

            $reservation = DB::table('data_voucher_provider_fund_reservations')
                ->where('data_voucher_redemption_id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation || $reservation->status !== 'active') {
                throw new RuntimeException(
                    'An active provider-fund reservation is required before submission.'
                );
            }

            if (
                $redemption->currency !== 'NGN'
                || trim((string) $redemption->recipient_phone) === ''
                || !preg_match(
                    '/^0[7-9][0-1][0-9]{8}$/',
                    trim((string) $redemption->recipient_phone)
                )
                || trim((string) $redemption->reference) === ''
                || strlen(trim((string) $redemption->reference)) > 255
                || (int) $redemption->provider_variation_id < 1
                || $redemption->provider_cost === null
            ) {
                throw new RuntimeException(
                    'The queued voucher redemption has invalid submission details.'
                );
            }

            if (
                (int) $reservation->api_provider_id !== (int) $provider->id
                || $reservation->currency !== 'NGN'
                || BigDecimal::of((string) $reservation->reserved_amount)
                    ->compareTo(BigDecimal::of((string) $redemption->provider_cost)) !== 0
            ) {
                throw new RuntimeException(
                    'The active reservation does not match the AccessVTU provider or redemption cost.'
                );
            }

            $phone = trim((string) $redemption->recipient_phone);
            $reference = trim((string) $redemption->reference);
            $variationId = (int) $redemption->provider_variation_id;
            $now = now();

            if (
                trim((string) $redemption->provider_reference) !== ''
                && !hash_equals(
                    trim((string) $redemption->provider_reference),
                    $reference
                )
            ) {
                throw new RuntimeException(
                    'The redemption already contains a conflicting provider reference.'
                );
            }

            if (
                trim((string) $reservation->provider_reference) !== ''
                && !hash_equals(
                    trim((string) $reservation->provider_reference),
                    $reference
                )
            ) {
                throw new RuntimeException(
                    'The reservation already contains a conflicting provider reference.'
                );
            }

            $attemptNumber = (int) DB::table('data_voucher_redemption_attempts')
                ->where('redemption_id', $redemptionId)
                ->max('attempt_number') + 1;

            $attemptId = DB::table('data_voucher_redemption_attempts')
                ->insertGetId([
                    'redemption_id' => $redemptionId,
                    'attempt_number' => $attemptNumber,
                    'action' => 'submit',
                    'outcome' => 'unknown',
                    'provider_reference' => $reference,
                    'request_data' => json_encode([
                        'provider' => 'accessvtu',
                        'variation_id' => $variationId,
                        'phone' => $phone,
                        'reference' => $reference,
                    ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                    'response_data' => null,
                    'error_message' => null,
                    'started_at' => $now,
                    'finished_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->where('status', 'queued')
                ->update([
                    'status' => 'submitting',
                    'submitted_at' => $now,
                    'provider_reference' => $reference,
                    'provider_outcome' => 'unknown',
                    'last_error' => null,
                    'updated_at' => $now,
                ]);

            DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'uncertain',
                    'provider_reference' => $reference,
                    'resolution_note' => 'Submission claim recorded; awaiting independent AccessVTU verification.',
                    'updated_at' => $now,
                ]);

            return [
                'attempt_id' => $attemptId,
                'phone' => $phone,
                'reference' => $reference,
                'variation_id' => $variationId,
            ];
        }, 3);
    }
    /**
     * Retain the reservation when provider submission may have occurred.
     */
    public function markUncertain(
        int $redemptionId,
        ?string $providerReference = null,
        ?string $note = null
    ): array {
        return $this->changeReservationState(
            $redemptionId,
            ['active', 'uncertain'],
            'uncertain',
            $providerReference,
            $note
        );
    }

    /**
     * Consume reserved funds only after independently confirmed delivery.
     */
    public function markConsumed(
        int $redemptionId,
        string $providerReference,
        ?string $note = null
    ): array {
        $providerReference = trim($providerReference);

        if ($providerReference === '') {
            throw new RuntimeException(
                'A verified provider reference is required to consume voucher funds.'
            );
        }

        return DB::transaction(function () use (
            $redemptionId,
            $providerReference,
            $note
        ): array {
            $redemption = DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$redemption) {
                throw new RuntimeException('Voucher redemption was not found.');
            }

            if (
                $redemption->status !== 'delivered'
                || trim((string) $redemption->provider_reference) === ''
                || !hash_equals(
                    trim((string) $redemption->provider_reference),
                    $providerReference
                )
            ) {
                throw new RuntimeException(
                    'Funds can only be consumed after delivery is confirmed against the matching provider reference.'
                );
            }

            $reservation = DB::table('data_voucher_provider_fund_reservations')
                ->where('data_voucher_redemption_id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Voucher provider reservation was not found.');
            }

            $reservationReference = trim((string) $reservation->provider_reference);

            if (
                $reservationReference !== ''
                && !hash_equals($reservationReference, $providerReference)
            ) {
                throw new RuntimeException(
                    'The reservation provider reference conflicts with the confirmed delivery reference.'
                );
            }

            if ($reservation->status === 'consumed') {
                return $this->reservationResult($reservation, true);
            }

            if (!in_array($reservation->status, ['active', 'uncertain'], true)) {
                throw new RuntimeException(
                    'Only active or uncertain voucher reservations can be consumed.'
                );
            }

            $updates = [
                'status' => 'consumed',
                'consumed_at' => now(),
                'provider_reference' => $providerReference,
                'updated_at' => now(),
            ];

            if ($note !== null && trim($note) !== '') {
                $updates['resolution_note'] = substr(trim($note), 0, 2000);
            }

            DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update($updates);

            $updated = DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, false);
        }, 3);
    }

    /**
     * Release an active reservation only before any provider submission began.
     */
    public function releaseBeforeSubmission(int $redemptionId, string $note): array
    {
        $note = trim($note);

        if ($note === '') {
            throw new RuntimeException('A reason is required to release a reservation.');
        }

        return DB::transaction(function () use ($redemptionId, $note): array {
            $redemption = DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$redemption) {
                throw new RuntimeException('Voucher redemption was not found.');
            }

            $reservation = DB::table('data_voucher_provider_fund_reservations')
                ->where('data_voucher_redemption_id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Voucher provider reservation was not found.');
            }

            if ($reservation->status === 'released') {
                return $this->reservationResult($reservation, true);
            }

            if (
                $reservation->status !== 'active'
                || $redemption->status !== 'queued'
                || $redemption->submitted_at !== null
                || trim((string) $redemption->provider_reference) !== ''
                || trim((string) $reservation->provider_reference) !== ''
            ) {
                throw new RuntimeException(
                    'Voucher reservation cannot be released because provider submission may have started.'
                );
            }

            DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'resolution_note' => substr($note, 0, 2000),
                    'updated_at' => now(),
                ]);

            $updated = DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, false);
        }, 3);
    }

    /**
     * Release an uncertain reservation only with verified non-delivery and non-debit evidence.
     * This does not create a customer-wallet refund.
     */
    public function releaseAfterVerifiedFailure(
        int $redemptionId,
        array $evidence,
        string $note
    ): array {
        $note = trim($note);

        if ($note === '') {
            throw new RuntimeException('A reason is required to release a failed reservation.');
        }

        return DB::transaction(function () use (
            $redemptionId,
            $evidence,
            $note
        ): array {
            $redemption = DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$redemption) {
                throw new RuntimeException('Voucher redemption was not found.');
            }

            $expectedReference = trim((string) $redemption->provider_reference);
            $returnedReference = trim(
                (string) ($evidence['provider_reference'] ?? '')
            );

            if (
                $redemption->status !== 'failed'
                || $expectedReference === ''
                || $returnedReference === ''
                || !hash_equals($expectedReference, $returnedReference)
                || ($evidence['verification_source'] ?? null)
                    !== 'accessvtu_transaction_query'
                || ($evidence['reference_verified'] ?? false) !== true
                || ($evidence['non_delivery_confirmed'] ?? false) !== true
                || ($evidence['non_debit_confirmed'] ?? false) !== true
            ) {
                throw new RuntimeException(
                    'Voucher reservation release requires authoritative matching-reference evidence of non-delivery and non-debit.'
                );
            }

            $reservation = DB::table('data_voucher_provider_fund_reservations')
                ->where('data_voucher_redemption_id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Voucher provider reservation was not found.');
            }

            if ($reservation->status === 'released') {
                return $this->reservationResult($reservation, true);
            }

            $reservationReference = trim((string) $reservation->provider_reference);

            if (
                $reservation->status !== 'uncertain'
                || $reservationReference === ''
                || !hash_equals($reservationReference, $expectedReference)
            ) {
                throw new RuntimeException(
                    'Only a matching uncertain voucher reservation can be released after verified failure.'
                );
            }

            DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'provider_reference' => $expectedReference,
                    'resolution_note' => substr($note, 0, 2000),
                    'updated_at' => now(),
                ]);

            $updated = DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult($updated, false);
        }, 3);
    }

    private function changeReservationState(
        int $redemptionId,
        array $allowedStatuses,
        string $newStatus,
        ?string $providerReference,
        ?string $note
    ): array {
        return DB::transaction(function () use (
            $redemptionId,
            $allowedStatuses,
            $newStatus,
            $providerReference,
            $note
        ): array {
            $redemption = DB::table('data_voucher_redemptions')
                ->where('id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$redemption) {
                throw new RuntimeException('Voucher redemption was not found.');
            }

            $reservation = DB::table('data_voucher_provider_fund_reservations')
                ->where('data_voucher_redemption_id', $redemptionId)
                ->lockForUpdate()
                ->first();

            if (!$reservation) {
                throw new RuntimeException('Voucher provider reservation was not found.');
            }

            if (!in_array($reservation->status, $allowedStatuses, true)) {
                throw new RuntimeException(
                    'Voucher reservation is not in a permitted state for this transition.'
                );
            }

            if ($newStatus === 'uncertain' && $redemption->submitted_at === null) {
                throw new RuntimeException(
                    'A voucher reservation can only become uncertain after provider submission has started.'
                );
            }

            $redemptionReference = trim((string) $redemption->provider_reference);
            $reservationReference = trim((string) $reservation->provider_reference);
            $incomingReference = trim((string) ($providerReference ?? ''));

            foreach ([$redemptionReference, $reservationReference] as $existingReference) {
                if (
                    $incomingReference !== ''
                    && $existingReference !== ''
                    && !hash_equals($existingReference, $incomingReference)
                ) {
                    throw new RuntimeException(
                        'The supplied provider reference conflicts with an existing redemption or reservation reference.'
                    );
                }
            }

            if (
                $redemptionReference !== ''
                && $reservationReference !== ''
                && !hash_equals($redemptionReference, $reservationReference)
            ) {
                throw new RuntimeException(
                    'The redemption and reservation contain conflicting provider references.'
                );
            }

            $updates = [
                'status' => $newStatus,
                'updated_at' => now(),
            ];

            if ($providerReference !== null && trim($providerReference) !== '') {
                $updates['provider_reference'] = substr(trim($providerReference), 0, 255);
            }

            if ($note !== null && trim($note) !== '') {
                $updates['resolution_note'] = substr(trim($note), 0, 2000);
            }

            DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->update($updates);

            $updated = DB::table('data_voucher_provider_fund_reservations')
                ->where('id', $reservation->id)
                ->first();

            return $this->reservationResult(
                $updated,
                $reservation->status === $newStatus
            );
        }, 3);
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

    private function reservationResult(object $reservation, bool $reused): array
    {
        return [
            'reserved' => true,
            'reused_existing' => $reused,
            'reservation_id' => (int) $reservation->id,
            'redemption_id' => (int) $reservation->data_voucher_redemption_id,
            'provider_id' => (int) $reservation->api_provider_id,
            'balance_snapshot_id' => (int) $reservation->balance_snapshot_id,
            'amount' => (string) $reservation->reserved_amount,
            'currency' => $reservation->currency,
            'status' => $reservation->status,
        ];
    }
}
