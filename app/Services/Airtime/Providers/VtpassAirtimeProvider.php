<?php

namespace App\Services\Airtime\Providers;

use App\Services\Airtime\Contracts\AirtimeProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class VtpassAirtimeProvider implements AirtimeProviderInterface
{

    private string $baseUrl;
    
private ?string $apiKey;
private ?string $secretKey;
private ?string $publicKey;
private int $timeout;
    public function __construct()
    {
        $config = config('vtu.providers.vtpass', []);

        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/') . '/';
        $this->apiKey = $config['api_key'] ?? null;
        $this->publicKey = $config['public_key'] ?? null;
        $this->secretKey = $config['secret_key'] ?? null;
        $this->timeout = (int) ($config['timeout'] ?? 30);
    }

    public function name(): string
    {
        return 'vtpass';
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== null
            && trim($this->apiKey) !== ''
            && $this->secretKey !== null
            && trim($this->secretKey) !== ''
            && str_starts_with($this->baseUrl, 'https://');
    }

    public function generateRequestId(): string
    {
        return now('Africa/Lagos')->format('YmdHi') . Str::lower(Str::random(20));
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
            '9mobile', 'etisalat' => 'etisalat',
            default => throw new RuntimeException('Unsupported VTpass network.'),
        };

        // VTpass requires a request_id beginning with Lagos YYYYMMDDHHmm.
        // The generated value is returned so the caller can persist it
        // before any later reconciliation attempt.
        $requestId = preg_match('/^\d{12}/', $reference)
            ? $reference
            : $this->generateRequestId();

        $raw = $this->post('/pay', [
            'request_id' => $requestId,
            'serviceID' => $serviceId,
            'amount' => $amount,
            'phone' => $phone,
        ]);

        return [
            'provider' => $this->name(),
            'provider_reference' => $requestId,
            'status' => $this->classify($raw),
            'raw' => $raw,
        ];
    }

    public function checkStatus(string $providerReference): array
    {
        $raw = $this->post('/requery', ['request_id' => $providerReference]);

        return [
            'provider' => $this->name(),
            'provider_reference' => $providerReference,
            'status' => $this->classify($raw),
            'raw' => $raw,
        ];
    }
    
    /**
 * Retrieve VTpass wallet balance.
 * This is a read-only request; it does not make a purchase.
 */
public function getWalletBalance(): array
{
    if (
        empty($this->apiKey)
        || empty($this->publicKey)
        || !str_starts_with($this->baseUrl, 'https://')
    ) {
        throw new RuntimeException(
            'VTpass balance credentials are not configured.'
        );
    }

    $response = Http::connectTimeout(10)
        ->timeout($this->timeout)
        ->acceptJson()
        ->withHeaders([
            'api-key' => $this->apiKey,
            'public-key' => $this->publicKey,
        ])
        ->get($this->baseUrl . 'balance');

    return [
        'http_status' => $response->status(),
        'transport_successful' => $response->successful(),
        'body' => $response->json(),
    ];
}

    private function classify(array $raw): string
    {
        // An unsuccessful HTTP response cannot establish a transaction outcome.
        if (($raw['transport_successful'] ?? false) !== true) {
            return 'unknown';
        }

        $payload = $raw['body'] ?? null;

        if (!is_array($payload)) {
            return 'unknown';
        }

        $code = (string) data_get($payload, 'code', '');
        $status = strtolower(trim((string) (
            data_get($payload, 'content.transactions.status')
            ?? data_get($payload, 'transactions.status')
            ?? data_get($payload, 'status')
            ?? ''
        )));

        if ($status === 'delivered') {
            return 'delivered';
        }

        if (
            in_array($status, ['failed', 'reversed'], true)
            || in_array($code, ['016', '040', '091'], true)
        ) {
            return 'failed';
        }

        if (
            in_array($status, ['pending', 'processing', 'initiated'], true)
            || in_array($code, ['044', '083', '089', '099'], true)
        ) {
            return 'pending';
        }

        // A VTPass code 000 alone is not proof of delivery.
        return 'unknown';
    }

    private function post(string $endpoint, array $payload): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('VTpass credentials are not configured.');
        }

        $response = Http::connectTimeout(10)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withHeaders([
                'api-key' => $this->apiKey,
                'secret-key' => $this->secretKey,
            ])
            ->post($this->baseUrl . ltrim($endpoint, '/'), $payload);

        // Preserve HTTP and provider response details for reconciliation.
        if (!$response->successful()) {
            return [
                'http_status' => $response->status(),
                'transport_successful' => false,
                'body' => $response->json(),
            ];
        }

        return [
            'http_status' => $response->status(),
            'transport_successful' => true,
            'body' => $response->json() ?? [],
        ];
    }
}
