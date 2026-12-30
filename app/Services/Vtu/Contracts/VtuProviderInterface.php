<?php

namespace App\Services\Vtu\Contracts;

interface VtuProviderInterface
{
    public function name(): string;

    public function isAvailable(string $service): bool;

    public function purchaseAirtime(array $data): array;

    public function purchaseData(array $data): array;

    public function purchaseCable(array $data): array;

    public function purchaseElectricity(array $data): array;

    public function purchaseEpin(array $data): array;

    public function checkTransaction(string $reference): array;
}