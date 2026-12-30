<?php

namespace App\Services\AirtimeToCash\Providers;

interface AirtimeToCashBalanceProviderInterface
{
    /**
     * Retrieve the provider's current wallet balance.
     *
     * Implementations must use a read-only provider operation.
     *
     * @return array{
     *     successful: bool,
     *     balance: numeric|null,
     *     currency: string|null,
     *     message: string|null
     * }
     */
    public function getBalance(): array;
}
