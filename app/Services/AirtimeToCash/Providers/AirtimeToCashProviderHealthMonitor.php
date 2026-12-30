<?php

namespace App\Services\AirtimeToCash\Providers;

use App\Models\AirtimeToCashProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AirtimeToCashProviderHealthMonitor
{
    public function __construct(
        private readonly AirtimeToCashProviderRegistry $registry
    ) {}

    public function run(): array
    {
        $summary = [
            'checked' => 0,
            'healthy' => 0,
            'degraded' => 0,
            'unavailable' => 0,
            'skipped' => 0,
        ];

        $providers = AirtimeToCashProvider::query()
            ->with(['networks' => fn ($query) => $query->where('is_enabled', true)])
            ->where('is_enabled', true)
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        foreach ($providers as $provider) {
            $result = $this->checkProvider($provider);

            if ($result === 'skipped') {
                $summary['skipped']++;
                continue;
            }

            $summary['checked']++;
            $summary[$result]++;
        }

        return $summary;
    }

    private function checkProvider(AirtimeToCashProvider $provider): string
    {
        $networks = $provider->networks;

        if ($networks->isEmpty()) {
            return $this->recordFailure($provider, null);
        }

        try {
            $adapter = $this->registry->adapterForProvider($provider);
        } catch (Throwable $exception) {
            Log::warning('Airtime-to-Cash health adapter resolution failed.', [
                'provider_id' => $provider->id,
                'exception' => get_class($exception),
            ]);

            return $this->recordFailure($provider, null);
        }

        // Only adapters whose details requests are confirmed GET requests.
        if (
            ! $adapter instanceof AccessVtuSwapProvider
            && ! $adapter instanceof GenericRestAirtimeToCashProvider
        ) {
            return 'skipped';
        }

        if ($adapter instanceof GenericRestAirtimeToCashProvider) {
            $configuration = $provider->configuration ?? [];

            $method = strtoupper((string) data_get(
                $configuration,
                'api.endpoints.details.method',
                'GET'
            ));

            if ($method !== 'GET') {
                Log::notice('Airtime-to-Cash health check skipped non-GET endpoint.', [
                    'provider_id' => $provider->id,
                    'method' => $method,
                ]);

                return 'skipped';
            }
        }

        $successfulNetworks = 0;
        $attemptedNetworks = 0;
        $responseTimes = [];

        foreach ($networks as $networkConfiguration) {
            $attemptedNetworks++;
            $startedAt = microtime(true);

            try {
                $result = $adapter->getNetworkDetails(
                    (string) $networkConfiguration->network
                );

                $responseTimes[] = (int) round(
                    (microtime(true) - $startedAt) * 1000
                );

                $httpSuccessful = ($result['http_successful'] ?? false) === true;
                $receivingNumber = $result['receiving_number'] ?? null;

                // Match the customer-facing requirement: a successful HTTP
                // response must also contain a usable receiving number.
                $hasValidReceivingNumber = is_scalar($receivingNumber)
                    && trim((string) $receivingNumber) !== '';

                if ($httpSuccessful && $hasValidReceivingNumber) {
                    $successfulNetworks++;
                }
            } catch (Throwable $exception) {
                $responseTimes[] = (int) round(
                    (microtime(true) - $startedAt) * 1000
                );

                Log::warning('Airtime-to-Cash network health check failed.', [
                    'provider_id' => $provider->id,
                    'network' => $networkConfiguration->network,
                    'exception' => get_class($exception),
                ]);
            }
        }

        $averageResponse = $responseTimes === []
            ? null
            : (int) round(array_sum($responseTimes) / count($responseTimes));

        if (
            $attemptedNetworks > 0
            && $successfulNetworks === $attemptedNetworks
        ) {
            DB::transaction(function () use ($provider, $averageResponse) {
                $locked = AirtimeToCashProvider::query()
                    ->lockForUpdate()
                    ->findOrFail($provider->id);

                $locked->forceFill([
                    'health_status' => 'healthy',
                    'last_health_check_at' => now(),
                    'consecutive_failures' => 0,
                    'average_response_ms' => $this->rollingAverage(
                        $locked->average_response_ms,
                        $averageResponse
                    ),
                ])->save();
            });

            return 'healthy';
        }

        return $this->recordFailure($provider, $averageResponse);
    }

    private function recordFailure(
        AirtimeToCashProvider $provider,
        ?int $responseTime
    ): string {
        return DB::transaction(function () use ($provider, $responseTime) {
            $locked = AirtimeToCashProvider::query()
                ->lockForUpdate()
                ->findOrFail($provider->id);

            $failures = (int) $locked->consecutive_failures + 1;

            $status = $failures >= 3
                ? 'unavailable'
                : 'degraded';

            $locked->forceFill([
                'health_status' => $status,
                'last_health_check_at' => now(),
                'consecutive_failures' => $failures,
                'average_response_ms' => $this->rollingAverage(
                    $locked->average_response_ms,
                    $responseTime
                ),
            ])->save();

            return $status;
        });
    }

    private function rollingAverage(mixed $previous, ?int $current): ?int
    {
        if ($current === null) {
            return $previous === null ? null : (int) $previous;
        }

        return $previous === null
            ? $current
            : (int) round(((int) $previous + $current) / 2);
    }
}
