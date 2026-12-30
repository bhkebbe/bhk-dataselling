<?php

namespace App\Services\Airtime\Contracts;

interface AirtimeProviderInterface
{
    public function name(): string;

    public function isConfigured(): bool;

    /**
     * Submit one airtime purchase.
     * Implementations must not automatically retry a purchase.
     */
    public function purchase(
        string $network,
        float $amount,
        string $phone,
        string $reference
    ): array;

    /**
     * Query an existing provider transaction only.
     * Must never submit a new purchase.
     */
    public function checkStatus(string $providerReference): array;
}
