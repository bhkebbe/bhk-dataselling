<?php

namespace App\Services\AirtimeToCash\Providers;

use App\Models\AirtimeToCashProvider;
use RuntimeException;

class AirtimeToCashProviderRegistry
{
    /**
     * Manually registered adapters, keyed by provider code.
     *
     * @var array<string, AirtimeToCashProviderInterface>
     */
    private array $adapters = [];

    public function register(AirtimeToCashProviderInterface $adapter): void
    {
        $code = strtolower(trim($adapter->code()));

        if ($code === '') {
            throw new RuntimeException(
                'An Airtime-to-Cash adapter must have a provider code.'
            );
        }

        $this->adapters[$code] = $adapter;
    }

    /**
     * Resolve a provider-specific adapter or the generic REST adapter.
     */
    public function adapterForProvider(
        AirtimeToCashProvider $provider
    ): AirtimeToCashProviderInterface {
        $code = strtolower(trim((string) $provider->code));
        $configuration = $provider->configuration ?? [];
        $apiConfiguration = is_array($configuration)
            ? ($configuration['api'] ?? [])
            : [];

        // Explicitly registered adapters take priority.
        if (isset($this->adapters[$code])) {
            return $this->adapters[$code];
        }

        // Use the generic REST engine for database-configured providers.
        if (
            is_array($apiConfiguration)
            && ($apiConfiguration['enabled'] ?? false) === true
        ) {
            return new GenericRestAirtimeToCashProvider($provider);
        }

        // Preserve the existing AccessVTU integration.
        return match ($code) {
            'accessvtu' => new AccessVtuSwapProvider($provider),
            default => throw new RuntimeException(
                "No Airtime-to-Cash adapter or enabled generic API configuration exists for provider [{$code}]."
            ),
        };
    }

    /**
     * Return enabled providers with an enabled network configuration
     * and a supported adapter.
     */
    public function availableForNetwork(string $network): array
    {
        return AirtimeToCashProvider::query()
            ->with(['networks' => function ($query) use ($network) {
                $query->where('network', $network)
                    ->where('is_enabled', true);
            }])
            // Only providers that have passed a health check may receive
            // new conversion requests. Unknown and unavailable providers
            // must be checked before they can enter transaction routing.
            ->where('is_enabled', true)
            ->where('health_status', 'healthy')
            ->whereHas('networks', function ($query) use ($network) {
                $query->where('network', $network)
                    ->where('is_enabled', true);
            })
            ->orderBy('priority')
            ->orderBy('id')
            ->get()
            ->filter(function (AirtimeToCashProvider $provider) {
                try {
                    $this->adapterForProvider($provider);
                    return true;
                } catch (RuntimeException) {
                    return false;
                }
            })
            ->values()
            ->all();
    }

    /**
     * Select the highest-priority supported provider.
     * This method does not submit a swap.
     */
    public function selectForNetwork(string $network): array
    {
        $providers = $this->availableForNetwork($network);

        if (empty($providers)) {
            throw new RuntimeException(
                "No enabled Airtime-to-Cash provider is available for {$network}."
            );
        }

        $provider = $providers[0];

        return [
            'provider' => $provider,
            'adapter' => $this->adapterForProvider($provider),
            'network_configuration' => $provider->networks->first(),
        ];
    }
}
