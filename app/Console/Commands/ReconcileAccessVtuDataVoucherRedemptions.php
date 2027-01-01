<?php

namespace App\Console\Commands;

use App\Services\Providers\AccessVtuDataProvider;
use App\Services\Providers\DataVoucherProviderFundReservationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcileAccessVtuDataVoucherRedemptions extends Command
{
    protected $signature = 'accessvtu:reconcile-data-voucher-redemptions {--limit=50}';

    protected $description = 'Independently verify AccessVTU WhatsApp data voucher deliveries without resubmitting purchases.';

    public function handle(
        AccessVtuDataProvider $provider,
        DataVoucherProviderFundReservationService $reservationService
    ): int {
        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100]]
        );

        if ($limit === false) {
            $this->error('Limit must be between 1 and 100.');

            return self::FAILURE;
        }

        if (!$provider->isAvailable()) {
            $this->error('AccessVTU is unavailable. No voucher redemptions were checked.');

            return self::FAILURE;
        }

        $eligibleIds = DB::table('data_voucher_redemptions')
            ->where('status', 'submitting')
            ->whereNotNull('provider_reference')
            ->whereNotNull('submitted_at')
            ->where(function ($query) {
                $query->whereNull('last_checked_at')
                    ->orWhere('last_checked_at', '<=', now()->subMinutes(5));
            })
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('data_voucher_provider_fund_reservations')
                    ->whereColumn(
                        'data_voucher_provider_fund_reservations.data_voucher_redemption_id',
                        'data_voucher_redemptions.id'
                    )
                    ->whereIn(
                        'data_voucher_provider_fund_reservations.status',
                        ['uncertain', 'active']
                    );
            })
            ->orderByRaw('COALESCE(last_checked_at, submitted_at) ASC')
            ->limit($limit)
            ->pluck('id');

        if ($eligibleIds->isEmpty()) {
            $this->info('No eligible uncertain voucher redemptions require reconciliation.');

            return self::SUCCESS;
        }

        $counts = [
            'delivered' => 0,
            'pending' => 0,
            'unknown' => 0,
            'errors' => 0,
            'skipped' => 0,
        ];

        foreach ($eligibleIds as $id) {
            $redemptionId = (int) $id;

            try {
                $redemption = DB::table('data_voucher_redemptions')
                    ->where('id', $redemptionId)
                    ->where('status', 'submitting')
                    ->first();

                if (
                    !$redemption
                    || !is_string($redemption->provider_reference)
                    || trim($redemption->provider_reference) === ''
                ) {
                    $counts['skipped']++;
                    continue;
                }

                // Always query the original submitted reference.
                $canonicalReference = trim($redemption->provider_reference);

                // Verify the reservation belongs to AccessVTU and carries
                // the same canonical reference before contacting the provider.
                $reservation = DB::table('data_voucher_provider_fund_reservations')
                    ->join(
                        'api_providers',
                        'api_providers.id',
                        '=',
                        'data_voucher_provider_fund_reservations.api_provider_id'
                    )
                    ->where(
                        'data_voucher_provider_fund_reservations.data_voucher_redemption_id',
                        $redemptionId
                    )
                    ->select([
                        'data_voucher_provider_fund_reservations.status',
                        'data_voucher_provider_fund_reservations.provider_reference',
                        'api_providers.code as provider_code',
                    ])
                    ->first();

                $reservationReference = $reservation
                    ? trim((string) $reservation->provider_reference)
                    : '';

                if (
                    !$reservation
                    || $reservation->provider_code !== 'accessvtu'
                    || !in_array($reservation->status, ['active', 'uncertain'], true)
                    || $reservationReference === ''
                    || !hash_equals($canonicalReference, $reservationReference)
                ) {
                    DB::table('data_voucher_redemptions')
                        ->where('id', $redemptionId)
                        ->where('status', 'submitting')
                        ->update([
                            'last_checked_at' => now(),
                            'last_error' => 'Reservation provider, state, or reference does not match the submitted voucher transaction. Manual reconciliation is required.',
                            'updated_at' => now(),
                        ]);

                    $counts['unknown']++;

                    $this->warn(
                        $canonicalReference
                        . ': reservation mismatch; provider was not queried and funds remain untouched.'
                    );

                    continue;
                }

                $result = $provider->checkDataTransactionStatus(
                    $canonicalReference
                );

                $returnedReference = $result['provider_reference'] ?? null;

                $referenceVerified = ($result['http_successful'] ?? false) === true
                    && ($result['reference_verified'] ?? false) === true
                    && is_string($returnedReference)
                    && trim($returnedReference) !== ''
                    && hash_equals(
                        $canonicalReference,
                        trim($returnedReference)
                    );

                $verifiedDelivery = $referenceVerified
                    && ($result['provider_status'] ?? null) === 'successful'
                    && ($result['outcome'] ?? null) === 'delivered';

                $verifiedPending = $referenceVerified
                    && ($result['outcome'] ?? null) === 'pending';

                // Store normalized verification evidence only.
                // Do not persist the provider's unrestricted response body.
                $encodedResponse = json_encode([
                    'provider' => $result['provider'] ?? null,
                    'provider_reference' => $result['provider_reference'] ?? null,
                    'outcome' => $result['outcome'] ?? 'unknown',
                    'provider_status' => $result['provider_status'] ?? null,
                    'http_status' => $result['http_status'] ?? null,
                    'http_successful' => ($result['http_successful'] ?? false) === true,
                    'reference_verified' => ($result['reference_verified'] ?? false) === true,
                    'checked_at' => $result['checked_at'] ?? now()->toIso8601String(),
                ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

                if ($verifiedDelivery) {
                    DB::transaction(function () use (
                        $redemptionId,
                        $canonicalReference,
                        $encodedResponse,
                        $reservationService
                    ): void {
                        $locked = DB::table('data_voucher_redemptions')
                            ->where('id', $redemptionId)
                            ->lockForUpdate()
                            ->first();

                        if (!$locked) {
                            throw new \RuntimeException(
                                'Voucher redemption was not found.'
                            );
                        }

                        if (
                            !is_string($locked->provider_reference)
                            || trim($locked->provider_reference) === ''
                            || !hash_equals(
                                $canonicalReference,
                                trim($locked->provider_reference)
                            )
                        ) {
                            throw new \RuntimeException(
                                'Voucher redemption canonical reference changed during reconciliation.'
                            );
                        }

                        if (!in_array($locked->status, ['submitting', 'delivered'], true)) {
                            throw new \RuntimeException(
                                'Voucher redemption state changed during reconciliation.'
                            );
                        }

                        $voucher = DB::table('data_vouchers')
                            ->where('id', $locked->voucher_id)
                            ->lockForUpdate()
                            ->first();

                        if (!$voucher) {
                            throw new \RuntimeException(
                                'The voucher associated with this redemption was not found.'
                            );
                        }

                        if (
                            (int) $voucher->sold_sale_id !== (int) $locked->sale_id
                        ) {
                            throw new \RuntimeException(
                                'Voucher sale ownership does not match the redemption sale.'
                            );
                        }

                        if (!in_array($voucher->status, ['sold', 'redeemed'], true)) {
                            throw new \RuntimeException(
                                'Voucher inventory status is not eligible for redemption completion.'
                            );
                        }

                        $now = now();

                        // Preserve the original redemption timestamp on retries.
                        DB::table('data_vouchers')
                            ->where('id', $voucher->id)
                            ->where('sold_sale_id', $locked->sale_id)
                            ->whereIn('status', ['sold', 'redeemed'])
                            ->update([
                                'status' => 'redeemed',
                                'redeemed_at' => $voucher->redeemed_at ?? $now,
                                'updated_at' => $now,
                            ]);

                        if ($locked->status === 'submitting') {
                            DB::table('data_voucher_redemptions')
                                ->where('id', $redemptionId)
                                ->where('status', 'submitting')
                                ->update([
                                    'status' => 'delivered',
                                    'provider_outcome' => 'delivered',
                                    'provider_response' => $encodedResponse,
                                    'last_checked_at' => $now,
                                    'delivered_at' => $now,
                                    'last_error' => null,
                                    'updated_at' => $now,
                                ]);
                        }

                        // Voucher completion and reservation consumption
                        // commit or roll back together.
                        $reservationService->markConsumed(
                            $redemptionId,
                            $canonicalReference,
                            'AccessVTU delivery independently verified.'
                        );
                    }, 3);

                    $counts['delivered']++;

                    $this->line(
                        $canonicalReference . ': VERIFIED DELIVERED; voucher redeemed; reservation consumed.'
                    );

                    continue;
                }

                $outcome = $verifiedPending ? 'pending' : 'unknown';

                DB::transaction(function () use (
                    $redemptionId,
                    $canonicalReference,
                    $encodedResponse,
                    $outcome,
                    $referenceVerified
                ): void {
                    $locked = DB::table('data_voucher_redemptions')
                        ->where('id', $redemptionId)
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$locked
                        || $locked->status !== 'submitting'
                        || !hash_equals(
                            trim((string) $locked->provider_reference),
                            $canonicalReference
                        )
                    ) {
                        return;
                    }

                    DB::table('data_voucher_redemptions')
                        ->where('id', $redemptionId)
                        ->update([
                            'provider_outcome' => $outcome,
                            'provider_response' => $encodedResponse,
                            'last_checked_at' => now(),
                            'last_error' => $referenceVerified
                                ? null
                                : 'Provider transaction could not be verified against the original submitted reference.',
                            'updated_at' => now(),
                        ]);
                }, 3);

                $counts[$outcome]++;

                $this->line(
                    $canonicalReference . ': ' . strtoupper($outcome)
                    . ' (reservation remains unresolved).'
                );
            } catch (Throwable $exception) {
                $counts['errors']++;

                DB::table('data_voucher_redemptions')
                    ->where('id', $redemptionId)
                    ->where('status', 'submitting')
                    ->update([
                        'last_checked_at' => now(),
                        'last_error' => 'Voucher reconciliation exception: '
                            . get_class($exception),
                        'updated_at' => now(),
                    ]);

                Log::error(
                    'AccessVTU voucher reconciliation failed; reservation remains unresolved.',
                    [
                        'redemption_id' => $redemptionId,
                        'exception_class' => get_class($exception),
                    ]
                );

                $this->warn(
                    'Redemption #' . $redemptionId
                    . ': verification error; no funds were released.'
                );
            }
        }

        $this->newLine();
        $this->info('AccessVTU voucher reconciliation summary');

        $this->table(
            ['Result', 'Count'],
            [
                ['Verified delivered', $counts['delivered']],
                ['Pending', $counts['pending']],
                ['Unknown', $counts['unknown']],
                ['Errors', $counts['errors']],
                ['Skipped', $counts['skipped']],
            ]
        );

        return self::SUCCESS;
    }
}
