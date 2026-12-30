<?php

namespace App\Services\Airtime\Providers;

use App\Services\Airtime\Contracts\AirtimeProviderInterface;
use App\Services\Providers\SmeApiService;

class SmeApiAirtimeProvider implements AirtimeProviderInterface
{
    public function __construct(private SmeApiService $smeApi)
    {
    }

    public function name(): string
    {
        return 'smeapi';
    }

    public function isConfigured(): bool
    {
        return $this->smeApi->isConfigured();
    }

    public function purchase(
        string $network,
        float $amount,
        string $phone,
        string $reference
    ): array {
        $response = $this->smeApi->purchaseAirtime(
            $network,
            $amount,
            $phone,
            $reference
        );

        return [
            'provider' => $this->name(),
            'provider_reference' => $reference,
            'status' => $this->classify($response),
            'raw' => $response,
        ];
    }

    public function checkStatus(string $providerReference): array
    {
        $response = $this->smeApi->checkTransactionStatus($providerReference);

        return [
            'provider' => $this->name(),
            'provider_reference' => $providerReference,
            'status' => $this->classify($response),
            'raw' => $response,
        ];
    }

    /**
     * Classify only explicit provider status values.
     * HTTP success or failure alone is not proof of delivery or failure.
     */
    private function classify(array $response): string
    {
        // An unsuccessful HTTP response cannot establish a transaction outcome.
        if (($response['http_successful'] ?? false) !== true) {
            return 'unknown';
        }

        $body = $response['body'] ?? null;

        if (!is_array($body)) {
            return 'unknown';
        }

        $status = strtolower(trim((string) (
            data_get($body, 'data.status')
            ?? data_get($body, 'data.Status')
            ?? data_get($body, 'transaction.status')
            ?? data_get($body, 'status')
            ?? data_get($body, 'Status')
            ?? data_get($body, 'data.transaction_status')
            ?? ''
        )));

        if (in_array($status, [
            'delivered',
            'successful',
            'success',
            'completed',
        ], true)) {
            return 'delivered';
        }

        if (in_array($status, [
            'failed',
            'failure',
            'rejected',
        ], true)) {
            return 'failed';
        }

        if (in_array($status, [
            'pending',
            'processing',
            'initiated',
            'in_progress',
        ], true)) {
            return 'pending';
        }

        return 'unknown';
    }
}
