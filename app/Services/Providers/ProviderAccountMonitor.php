<?php

namespace App\Services\Providers;

use App\Models\ApiProvider;
use App\Services\Providers\AccessVtuConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Throwable;

class ProviderAccountMonitor
{
    public function __construct(
        private readonly SmeApiService $smeApiService
    ) {
    }

    public function check(ApiProvider $provider): array
    {
        $startedAt = hrtime(true);

        $result = [
            'provider' => $provider->name,
            'health' => 'unknown',
            'balance_status' => 'unverified',
            'balance' => null,
            'response_ms' => 0,
            'http_status' => null,
            'message' => 'No monitoring check has been completed.',
            'numeric_paths' => [],
        ];

        try {
            return match (strtolower((string) $provider->code)) {
                'smeapi' => $this->checkSmeApi($provider, $result, $startedAt),
                'accessvtu' => $this->checkAccessVtu($provider, $result, $startedAt),
                default => $this->unsupportedProvider($result),
            };
        } catch (Throwable $exception) {
            $result['response_ms'] = $this->elapsedMilliseconds($startedAt);
            $result['health'] = 'unavailable';
            $result['message'] = 'The account check failed. See application logs for diagnostic details.';

            Log::warning('Provider account monitoring failed.', [
                'provider_code' => $provider->code,
                'exception' => get_class($exception),
            ]);

            $this->persistHealth($provider, 'unavailable', $result['message'], $result['response_ms']);

            return $result;
        }
    }

    private function checkSmeApi(
        ApiProvider $provider,
        array $result,
        int $startedAt
    ): array {
        if (!$this->smeApiService->isConfigured()) {
            $result['health'] = 'unavailable';
            $result['message'] = 'SMEAPI credentials or HTTPS configuration are incomplete.';
            $this->persistHealth($provider, 'unavailable', $result['message'], $result['response_ms']);

            return $result;
        }

        $response = $this->smeApiService->getWalletBalance();

        $result['response_ms'] = $this->elapsedMilliseconds($startedAt);

        if (!is_array($response)) {
            $result['health'] = 'unavailable';
            $result['message'] = 'SMEAPI returned an unexpected response structure.';
            $this->persistHealth($provider, 'unavailable', $result['message'], $result['response_ms']);

            return $result;
        }

        $result['http_status'] = $response['http_status'] ?? null;

        if (($response['http_successful'] ?? false) !== true) {
            $result['health'] = 'unavailable';
            $result['message'] = 'SMEAPI account endpoint did not return a successful HTTP response.';
            $this->persistHealth($provider, 'unavailable', $result['message'], $result['response_ms']);

            return $result;
        }

        $result['health'] = 'healthy';

        $body = $response['body'] ?? null;

        if (is_string($body)) {
            $decoded = json_decode($body, true);
            $body = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
        }

        if (is_array($body)) {
            $result['numeric_paths'] = $this->findNumericPaths($body);
        }

        $result['message'] = empty($result['numeric_paths'])
            ? 'SMEAPI account endpoint is reachable. No numeric response fields were identified.'
            : 'SMEAPI account endpoint is reachable. Numeric field names were detected, but the wallet-balance field is not verified.';

        $this->persistHealth($provider, 'healthy', null, $result['response_ms']);

        // A reachable account endpoint does not prove a wallet balance.
        // Keep balance_status and wallet_balance unchanged.
        return $result;
    }

    private function checkAccessVtu(
        ApiProvider $provider,
        array $result,
        int $startedAt
    ): array {
        $configuration = app(AccessVtuConfiguration::class);

        if (!$configuration->isConfigured()) {
            $result['health'] = 'unavailable';
            $result['message'] = 'AccessVTU URL or API key is not configured.';
            $this->persistHealth($provider, 'unavailable', $result['message']);

            return $result;
        }

        $url = $configuration->baseUrl();
        $key = $configuration->apiKey();

        $response = Http::acceptJson()
            ->withHeaders(['Authorization' => 'Token ' . $key])
            ->timeout(15)
            ->get($url . '/data_plans');

        $result['response_ms'] = $this->elapsedMilliseconds($startedAt);
        $result['http_status'] = $response->status();

        $payload = $response->json();
        $plans = is_array($payload) && array_is_list($payload)
            ? $payload
            : (is_array($payload) && isset($payload['data']) && is_array($payload['data'])
                ? $payload['data']
                : []);

        $validCatalogue = $response->successful()
            && count($plans) > 0
            && isset($plans[0]['plan_id'], $plans[0]['network'], $plans[0]['datasize'], $plans[0]['price']);

        if (!$validCatalogue) {
            $result['health'] = 'unavailable';
            $result['message'] = 'AccessVTU data catalogue endpoint did not return a valid plan catalogue.';
            $this->persistHealth(
                $provider,
                'unavailable',
                $result['message'],
                $result['response_ms']
            );

            return $result;
        }

        $result['health'] = 'healthy';
        $result['message'] = 'AccessVTU API is reachable and its data catalogue is valid. Wallet balance and purchase capability are not verified.';

        $this->persistHealth($provider, 'healthy', null, $result['response_ms']);

        return $result;
    }

    private function unsupportedProvider(array $result): array
    {
        $result['health'] = 'unknown';
        $result['message'] = 'No approved read-only account-check adapter exists for this provider.';

        return $result;
    }

    private function persistHealth(
        ApiProvider $provider,
        string $status,
        ?string $error,
        ?int $responseMs = null
    ): void {
        if (!in_array($status, ['healthy', 'degraded', 'unavailable'], true)) {
            return;
        }

        try {
            $values = [
                'health_status' => $status,
                'last_health_check_at' => now(),
                'last_error' => $error,
                'updated_at' => now(),
            ];

            if ($responseMs !== null && $responseMs > 0) {
                $safeResponseMs = max(1, min(2147483647, $responseMs));
                $values['average_response_ms'] = DB::raw(
                    "CASE WHEN average_response_ms IS NULL THEN {$safeResponseMs} ELSE ROUND((average_response_ms * 4 + {$safeResponseMs}) / 5) END"
                );
            }

            if ($status === 'healthy') {
                $values['consecutive_failures'] = 0;
            } else {
                $values['consecutive_failures'] = DB::raw('consecutive_failures + 1');
            }

            ApiProvider::query()
                ->whereKey($provider->getKey())
                ->update($values);
        } catch (Throwable $exception) {
            Log::error('Could not persist provider health monitoring result.', [
                'provider_code' => $provider->code,
                'exception' => get_class($exception),
            ]);
        }
    }

    private function elapsedMilliseconds(int $startedAt): int
    {
        return (int) ((hrtime(true) - $startedAt) / 1_000_000);
    }

    private function findNumericPaths(
        array $data,
        string $prefix = '',
        int $depth = 0
    ): array {
        if ($depth >= 8) {
            return [];
        }

        $paths = [];

        foreach ($data as $key => $value) {
            $path = $prefix === ''
                ? (string) $key
                : $prefix . '.' . (string) $key;

            if (is_int($value) || is_float($value)) {
                if (is_finite((float) $value)) {
                    $paths[] = $path;
                }
            } elseif (is_array($value)) {
                $paths = array_merge(
                    $paths,
                    $this->findNumericPaths($value, $path, $depth + 1)
                );
            }

            if (count($paths) >= 50) {
                return array_slice(array_values(array_unique($paths)), 0, 50);
            }
        }

        return array_slice(array_values(array_unique($paths)), 0, 50);
    }
}
