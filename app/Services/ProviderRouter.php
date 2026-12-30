<?php

namespace App\Services;

use App\Services\Providers\ProviderInterface;
use App\Services\Providers\AccessVtuDataProvider;
use App\Services\Providers\SmeApiService;
use App\Services\Providers\VtpassService;
use RuntimeException;

class ProviderRouter
{
    public function __construct(
        private SmeApiService $smeApi,
        private VtpassService $vtpass,
        private AccessVtuDataProvider $accessVtu,
    ) {}

    public function defaultProvider(): ProviderInterface
    {
        $preferred = strtolower((string) config('vtu.default_data_provider', 'smeapi'));
        return $this->provider($preferred);
    }

    public function provider(string $name): ProviderInterface
    {
        $provider = match (strtolower(trim($name))) {
            'smeapi' => $this->smeApi,
            'vtpass' => $this->vtpass,
            'accessvtu' => $this->accessVtu,
            default => throw new RuntimeException('The requested data provider is not enabled.'),
        };
        if (!$provider->isAvailable()) throw new RuntimeException(ucfirst($provider->name()).' API credentials are not configured.');
        return $provider;
    }
}
