<?php

namespace App\Services\Providers;

interface ProviderInterface
{
    /**
     * Provider name.
     */
    public function name(): string;

    /**
     * Check whether the provider is configured and available.
     */
    public function isAvailable(): bool;

    /**
     * Get the provider's current cost for a data plan.
     *
     * Returns null when the provider does not have
     * a matching plan or the price cannot be determined.
     */
    public function getDataPlanCost(array $plan): ?float;

    /**
     * Purchase a data plan.
     */
    public function purchaseData(
        array $plan,
        string $phoneNumber,
        string $reference
    ): array;
}