<?php

namespace App\Services\AirtimeToCash\Providers;

interface AirtimeToCashProviderInterface
{
    /**
     * Return the provider's unique code.
     */
    public function code(): string;

    /**
     * Retrieve supported network details, rates and receiving numbers.
     */
    public function getNetworkDetails(string $network): array;

    /**
     * Submit a customer's airtime transfer/swap request.
     */
    public function submitSwap(array $details): array;

    /**
     * Check an existing swap using its original provider reference.
     */
    public function checkSwapStatus(string $providerReference): array;

    /**
     * Classify a provider response.
     *
     * Return only: delivered, failed, pending or unknown.
     * Final outcomes must only be returned when supported by
     * the provider's documented response and verification rules.
     */
    public function classifyStatus(array $response): string;
}
