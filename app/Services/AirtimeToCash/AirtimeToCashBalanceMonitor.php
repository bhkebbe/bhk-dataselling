<?php

namespace App\Services\AirtimeToCash;

use App\Models\AirtimeToCashProvider;
use App\Services\AirtimeToCash\Providers\AirtimeToCashBalanceProviderInterface;
use App\Services\AirtimeToCash\Providers\AirtimeToCashProviderRegistry;
use App\Services\AirtimeToCash\Providers\GenericRestAirtimeToCashProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AirtimeToCashBalanceMonitor
{
    public function __construct(
        private readonly AirtimeToCashProviderRegistry $registry
    ) {
    }

    /**
     * Perform and record one provider balance check.
     *
     * Failed and unsupported checks never overwrite the last confirmed
     * balance. Raw provider responses and credentials are not persisted.
     */
    public function checkProvider(AirtimeToCashProvider $provider): array
    {
        $startedAt = hrtime(true);
        $checkedAt = now();

        $outcome = [
            'status' => 'unavailable',
            'balance' => null,
            'currency' => null,
            'error' => 'Provider balance check could not be completed. Check the provider configuration and application logs.',
        ];

        try {
            $adapter = $this->registry->adapterForProvider($provider);

            if (! $adapter instanceof AirtimeToCashBalanceProviderInterface) {
                $outcome = [
                    'status' => 'unsupported',
                    'balance' => null,
                    'currency' => null,
                    'error' => 'Provider does not support balance monitoring.',
                ];
            } elseif ($adapter instanceof GenericRestAirtimeToCashProvider) {
                $api = data_get($provider->configuration, 'api', []);
                $endpoint = is_array($api)
                    ? ($api['endpoints']['balance'] ?? null)
                    : null;
                $balancePath = is_array($api)
                    ? data_get($api, 'response.balance.balance_path')
                    : null;

                if (
                    ! is_array($endpoint)
                    || blank($endpoint['path'] ?? null)
                    || strtoupper((string) ($endpoint['method'] ?? 'GET')) !== 'GET'
                    || blank($balancePath)
                ) {
                    $outcome = [
                        'status' => 'unsupported',
                        'balance' => null,
                        'currency' => null,
                        'error' => 'A valid read-only balance endpoint and response mapping are not configured.',
                    ];
                }
            }

            if (
                $outcome['status'] !== 'unsupported'
                && $adapter instanceof AirtimeToCashBalanceProviderInterface
            ) {
                $result = $adapter->getBalance();

                if (($result['successful'] ?? false) !== true) {
                    $message = $result['message'] ?? null;
                    $message = is_string($message) && trim($message) !== ''
                        ? substr(trim(preg_replace('/[\r\n\t]+/', ' ', $message)), 0, 500)
                        : 'Provider did not return a successful balance response.';

                    $outcome = [
                        'status' => 'unavailable',
                        'balance' => null,
                        'currency' => null,
                        'error' => $message,
                    ];
                } else {
                    $balance = $this->normalizeDecimal($result['balance'] ?? null);

                    if ($balance === null) {
                        $outcome = [
                            'status' => 'unavailable',
                            'balance' => null,
                            'currency' => null,
                            'error' => 'Provider returned an invalid or unsupported balance value.',
                        ];
                    } else {
                        $currency = $result['currency'] ?? null;
                        $currency = is_scalar($currency) ? trim((string) $currency) : '';

                        if ($currency === '' || strlen($currency) > 10) {
                            $currency = null;
                        } else {
                            $currency = strtoupper($currency);
                        }

                        $threshold = $provider->low_balance_threshold;
                        $normalizedThreshold = $threshold !== null
                            ? $this->normalizeDecimal((string) $threshold)
                            : null;

                        if ($threshold !== null && $normalizedThreshold === null) {
                            throw new RuntimeException('The configured low-balance threshold is invalid.');
                        }

                        $status = $normalizedThreshold !== null
                            && $this->compareDecimals($balance, $normalizedThreshold) <= 0
                                ? 'low'
                                : 'healthy';

                        $outcome = [
                            'status' => $status,
                            'balance' => $balance,
                            'currency' => $currency,
                            'error' => null,
                        ];
                    }
                }
            }
        } catch (Throwable $exception) {
            Log::warning('Airtime-to-Cash balance check failed.', [
                'provider_id' => $provider->id,
                'exception' => get_class($exception),
            ]);

            $outcome = [
                'status' => 'unavailable',
                'balance' => null,
                'currency' => null,
                'error' => 'Provider balance check could not be completed. Check the provider configuration and application logs.',
            ];
        }

        // Persistence is deliberately outside the provider exception handler.
        // Database failures must propagate instead of being recorded as outages.
        return $this->recordResult(
            $provider,
            $outcome['status'],
            $outcome['balance'],
            $outcome['currency'],
            $outcome['error'],
            $checkedAt,
            $startedAt
        );
    }

    /**
     * Normalize a monetary value without floating-point arithmetic.
     * The database stores DECIMAL(18,2), so excess non-zero precision is rejected.
     */
    private function normalizeDecimal(mixed $value): ?string
    {
        if (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value)) {
            // A float cannot safely represent arbitrarily large monetary values.
            if (! is_finite($value) || abs($value) > 90071992547409.91) {
                return null;
            }

            $value = (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (! preg_match('/\A\d+(?:\.\d+)?\z/D', $value)) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = rtrim($fraction, '0');

        if (strlen($whole) > 16 || strlen($fraction) > 2) {
            return null;
        }

        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    /**
     * Compare normalized non-negative decimal strings exactly.
     */
    private function compareDecimals(string $left, string $right): int
    {
        [$leftWhole, $leftFraction] = explode('.', $left, 2);
        [$rightWhole, $rightFraction] = explode('.', $right, 2);

        if (strlen($leftWhole) !== strlen($rightWhole)) {
            return strlen($leftWhole) <=> strlen($rightWhole);
        }

        $wholeComparison = strcmp($leftWhole, $rightWhole);

        if ($wholeComparison !== 0) {
            return $wholeComparison <=> 0;
        }

        return strcmp($leftFraction, $rightFraction) <=> 0;
    }

    /**
     * Persist the monitoring result and its history atomically.
     */
    private function recordResult(
        AirtimeToCashProvider $provider,
        string $status,
        ?string $balance,
        ?string $currency,
        ?string $error,
        $checkedAt,
        int $startedAt
    ): array {
        $responseTime = max(
            0,
            (int) round((hrtime(true) - $startedAt) / 1_000_000)
        );

        $threshold = $provider->low_balance_threshold;

        DB::transaction(function () use (
            $provider,
            $status,
            $balance,
            $currency,
            $error,
            $checkedAt,
            $responseTime,
            $threshold
        ) {
            $provider->forceFill([
                'balance_status' => $status,
                'last_balance_check_at' => $checkedAt,
                'balance_error' => $error,

                // Only a confirmed successful response may update balance.
                ...($balance !== null ? [
                    'wallet_balance' => $balance,
                    'balance_currency' => $currency
                        ?? $provider->balance_currency,
                ] : []),
            ])->save();

            $provider->balanceHistories()->create([
                'balance' => $balance,
                'currency' => $balance !== null
                    ? ($currency ?? $provider->balance_currency)
                    : null,
                'status' => $status,
                'threshold' => $threshold,
                'response_time_ms' => $responseTime,
                'error_message' => $error,
                'checked_at' => $checkedAt,
            ]);
        });

        return [
            'provider_id' => $provider->id,
            'provider' => $provider->name,
            'status' => $status,
            'balance' => $balance,
            'currency' => $balance !== null
                ? ($currency ?? $provider->balance_currency)
                : null,
            'threshold' => $threshold,
            'response_time_ms' => $responseTime,
            'checked_at' => $checkedAt->toDateTimeString(),
            'message' => $error,
        ];
    }
}
