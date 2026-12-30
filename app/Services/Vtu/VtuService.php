<?php

namespace App\Services\Vtu;

use App\Services\Vtu\Contracts\VtuProviderInterface;
use App\Services\Vtu\Providers\VtpassProvider;
use InvalidArgumentException;

class VtuService
{
    protected array $providers = [];

    public function __construct()
    {
        $this->addProvider(
            app(VtpassProvider::class)
        );
    }

    public function addProvider(
        VtuProviderInterface $provider
    ): void {
        $this->providers[$provider->name()] = $provider;
    }

    public function provider(
        string $name
    ): VtuProviderInterface {
        if (! isset($this->providers[$name])) {
            throw new InvalidArgumentException(
                "VTU provider [{$name}] is not registered."
            );
        }

        return $this->providers[$name];
    }

    public function defaultProvider(): VtuProviderInterface
    {
        return $this->provider(
            config('vtu.default', 'vtpass')
        );
    }

    public function availableProviders(
        string $service
    ): array {
        return collect($this->providers)
            ->filter(
                fn (
                    VtuProviderInterface $provider
                ) => $provider->isAvailable($service)
            )
            ->keys()
            ->values()
            ->all();
    }
}