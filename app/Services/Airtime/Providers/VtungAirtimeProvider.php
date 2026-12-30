<?php

namespace App\Services\Airtime\Providers;

use App\Services\Airtime\Contracts\AirtimeProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VtungAirtimeProvider implements AirtimeProviderInterface
{
    private string $baseUrl;
    private ?string $apiKey;
    private int $timeout;

    public function __construct()
    {
        $config = config('services.vtung', []);

        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->apiKey = $config['api_key'] ?? null;
        $this->timeout = (int) ($config['timeout'] ?? 45);
    }

    public function name(): string
    {
        return 'vtung';
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== null
            && trim($this->apiKey) !== ''
            && str_starts_with($this->baseUrl, 'https://');
    }

    public function purchase(
        string $network,
        float $amount,
        string $phone,
        string $reference
    ): array {
        $serviceId = match (strtolower(trim($network))) {
            'mtn' => 'mtn',
            'airtel' => 'airtel',
            'glo' => 'glo',
            '9mobile', 'etisalat' => '9mobile',
            default => throw new RuntimeException('Unsupported VTU.ng network.'),
        };

        $raw = $this->request(
            'POST',
            '/bills/airtime',
            [
                'service_id' => $serviceId,
                'amount' => $amount,
                'phone' => $phone,
            ],
            $reference
        );

        return [
            'provider' => $this->name(),
            'provider_reference' => $reference,
            'status' => $this->classify($raw),
            'raw' => $raw,
        ];
    }

    public function checkStatus(string $providerReference): array
    {
        $raw = $this->request(
            'GET',
            '/transactions/' . rawurlencode($providerReference) . '?type=bill_payment',
            [],
            $providerReference
        );

        return [
            'provider' => $this->name(),
            'provider_reference' => $providerReference,
            'status' => $this->classify($raw),
            'raw' => $raw,
        ];
    }

    private function classify(array $raw): string
    {
        // An unsuccessful HTTP response cannot establish a transaction outcome.
        if (($raw['transport_successful'] ?? false) !== true) {
            return 'unknown';
        }

        $body = $raw['body'] ?? null;

        if (!is_array($body)) {
            return 'unknown';
        }

        $status = strtolower(trim((string) (
            data_get($body, 'data.status')
            ?? data_get($body, 'status')
            ?? ''
        )));

        return match ($status) {
            'completed' => 'delivered',
            'failed', 'refunded' => 'failed',
            'processing', 'pending' => 'pending',
            default => 'unknown',
        };
    }

    private function request(
        string $method,
        string $path,
        array $payload,
        string $idempotencyKey
    ): array {
        if (!$this->isConfigured()) {
            throw new RuntimeException('VTU.ng API credentials are not configured.');
        }

        $request = Http::connectTimeout(10)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withToken($this->apiKey)
            ->withHeaders(['Idempotency-Key' => $idempotencyKey]);

        $response = $method === 'GET'
            ? $request->get($this->baseUrl . '/v1' . $path)
            : $request->post($this->baseUrl . '/v1' . $path, $payload);

        return [
            'http_status' => $response->status(),
            'transport_successful' => $response->successful(),
            'body' => $response->json(),
        ];
    }
}
