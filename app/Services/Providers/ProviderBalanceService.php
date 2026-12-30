<?php

namespace App\Services\Providers;

use App\Models\ApiProvider;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class ProviderBalanceService
{
    /**
     * Retrieve and persist the latest verified AccessVTU wallet balance.
     *
     * Failed checks preserve the last known amount but invalidate its
     * verification timestamp so stale balances cannot authorize purchases.
     */
    public function refreshAccessVtuBalance(): array
    {
        $provider = ApiProvider::where('code', 'accessvtu')->first();

        if (!$provider) {
            return [
                'verified' => false,
                'error' => 'provider_record_not_found',
            ];
        }

        if (!Schema::hasTable('provider_balance_snapshots')) {
            throw new RuntimeException(
                'The provider_balance_snapshots table does not exist.'
            );
        }

        try {
            $result = (new AccessVtuDataProvider())->checkWalletBalance();
        } catch (Throwable $exception) {
            logger()->warning('AccessVTU balance refresh failed.', [
                'exception_class' => get_class($exception),
            ]);

            $result = [
                'verified' => false,
                'error' => 'balance_request_failed',
            ];
        }

        $verified = ($result['verified'] ?? false) === true;
        $checkedAt = now();

        $balance = null;

        if ($verified) {
            $balanceInput = $result['balance'] ?? null;
            $balanceString = is_string($balanceInput)
                || is_int($balanceInput)
                || is_float($balanceInput)
                    ? trim((string) $balanceInput)
                    : '';

            if (
                !preg_match('/^\\d{1,13}(?:\\.\\d{1,2})?$/D', $balanceString)
                || ($result['currency'] ?? null) !== 'NGN'
            ) {
                $verified = false;
                $result = [
                    'verified' => false,
                    'error' => 'invalid_balance_service_result',
                ];
            } else {
                $balance = (string) BigDecimal::of($balanceString)
                    ->toScale(2, RoundingMode::UNNECESSARY);
            }
        }

        $cashbackVerified = $verified
            && ($result['cashback_verified'] ?? false) === true;
        $cashbackBalance = null;

        if ($cashbackVerified) {
            $cashbackInput = $result['cashback_balance'] ?? null;
            $cashbackString = is_string($cashbackInput)
                || is_int($cashbackInput)
                || is_float($cashbackInput)
                    ? trim((string) $cashbackInput)
                    : '';

            if (preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $cashbackString) === 1) {
                $cashbackBalance = (string) BigDecimal::of($cashbackString)
                    ->toScale(2, RoundingMode::UNNECESSARY);
            } else {
                $cashbackVerified = false;
            }
        }

        DB::transaction(function () use (
            $provider,
            $result,
            $verified,
            $balance,
            $cashbackVerified,
            $cashbackBalance,
            $checkedAt
        ): void {
            $lockedProvider = ApiProvider::whereKey($provider->id)
                ->lockForUpdate()
                ->firstOrFail();

            DB::table('provider_balance_snapshots')->insert([
                'api_provider_id' => $lockedProvider->id,
                'wallet_balance' => $balance,
                'bonus_balance' => $cashbackVerified ? $cashbackBalance : null,
                'currency' => 'NGN',
                'balance_source' => 'api',
                'verification_status' => $verified ? 'verified' : 'unverified',
                'is_opening_snapshot' => false,
                'evidence_path' => null,
                'verification_note' => $verified
                    ? ($cashbackVerified
                        ? 'Main wallet and cashback balance retrieved from AccessVTU /user endpoint.'
                        : 'Main wallet retrieved from AccessVTU /user endpoint; cashback balance unavailable or invalid.')
                    : null,
                'error_message' => $verified
                    ? null
                    : substr((string) ($result['error'] ?? 'verification_failed'), 0, 65000),
                'recorded_by' => null,
                'recorded_at' => $checkedAt,
                'created_at' => $checkedAt,
                'updated_at' => $checkedAt,
            ]);

            $lockedProvider->forceFill([
                'balance_currency' => 'NGN',
                'balance_status' => $verified ? 'verified' : 'unverified',
                'last_balance_check_at' => $verified ? $checkedAt : null,
                'balance_error' => $verified
                    ? null
                    : (string) ($result['error'] ?? 'verification_failed'),
            ]);

            if ($verified) {
                $lockedProvider->wallet_balance = $balance;
            }

            $lockedProvider->save();
        });

        return [
            'verified' => $verified,
            'provider' => 'accessvtu',
            'balance' => $verified ? $balance : null,
            'cashback_verified' => $cashbackVerified,
            'cashback_balance' => $cashbackVerified ? $cashbackBalance : null,
            'currency' => 'NGN',
            'checked_at' => $checkedAt->toIso8601String(),
            'error' => $verified ? null : ($result['error'] ?? 'verification_failed'),
        ];
    }
}
