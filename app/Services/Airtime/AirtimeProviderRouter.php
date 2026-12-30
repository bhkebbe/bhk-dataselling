<?php

namespace App\Services\Airtime;

use App\Services\Airtime\Contracts\AirtimeProviderInterface;
use App\Services\Airtime\Providers\AccessVtuAirtimeProvider;
use App\Services\Airtime\Providers\SmeApiAirtimeProvider;
use App\Services\Airtime\Providers\VtpassAirtimeProvider;
use App\Services\Airtime\Providers\VtungAirtimeProvider;
use RuntimeException;

class AirtimeProviderRouter
{
    /** @var array<string, AirtimeProviderInterface> */
    private array $providers = [];

    public function __construct(
        AccessVtuAirtimeProvider $accessVtu,
        SmeApiAirtimeProvider $smeApi,
        VtpassAirtimeProvider $vtpass,
        VtungAirtimeProvider $vtung
    ) {
        $this->register($accessVtu);
        $this->register($smeApi);
        $this->register($vtpass);
        $this->register($vtung);
    }

    public function register(AirtimeProviderInterface $provider): void
    {
        $this->providers[strtolower($provider->name())] = $provider;
    }

    public function get(string $name): AirtimeProviderInterface
    {
        $name = strtolower(trim($name));
        $provider = $this->providers[$name] ?? null;

        if (
            !$provider
            || !$this->isEnabled($name)
            || !$provider->isConfigured()
        ) {
            throw new RuntimeException(
                "Airtime provider [{$name}] is unavailable, disabled, or not configured."
            );
        }

        return $provider;
    }

    /**
     * Resolve the provider recorded on an existing transaction.
     *
     * Disabled providers may still be queried for historical transactions.
     * This method must only be used for status lookups, never purchases.
     */
    public function getForStatusCheck(string $name): AirtimeProviderInterface
    {
        $name = strtolower(trim($name));
        $provider = $this->providers[$name] ?? null;

        if (!$provider || !$provider->isConfigured()) {
            throw new RuntimeException(
                "Original airtime provider [{$name}] is unavailable or not configured."
            );
        }

        return $provider;
    }

    public function availableInPriorityOrder(): array
    {
        $priority = (array) config('airtime.providers', []);
        asort($priority);

        $available = [];

        foreach (array_keys($priority) as $name) {
            $name = strtolower((string) $name);
            $provider = $this->providers[$name] ?? null;

            if (
                $provider
                && $this->isEnabled($name)
                && $provider->isConfigured()
            ) {
                $available[] = $provider;
            }
        }

        return $available;
    }

    public function firstAvailable(): AirtimeProviderInterface
    {
        return $this->availableInPriorityOrder()[0]
            ?? throw new RuntimeException(
                'No enabled and configured airtime provider is currently available.'
            );
    }

    private function isEnabled(string $name): bool
    {
        return in_array(
            $name,
            (array) config('airtime.enabled_providers', ['accessvtu']),
            true
        );
    }
}
