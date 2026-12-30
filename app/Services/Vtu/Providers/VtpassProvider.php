<?php

namespace App\Services\Vtu\Providers;

use App\Services\Vtu\Contracts\VtuProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class VtpassProvider implements VtuProviderInterface
{
    protected string $baseUrl;
    protected ?string $apiKey;
    protected ?string $publicKey;
    protected ?string $secretKey;
    protected int $timeout;

    public function __construct()
    {
        $config = config('vtu.providers.vtpass');

        $this->baseUrl = rtrim(
            $config['base_url'],
            '/'
        ) . '/';

        $this->apiKey = $config['api_key'] ?? null;
        $this->publicKey = $config['public_key'] ?? null;
        $this->secretKey = $config['secret_key'] ?? null;
        $this->timeout = $config['timeout'] ?? 30;
    }

    public function name(): string
    {
        return 'vtpass';
    }

    public function isAvailable(string $service): bool
    {
        return in_array(
            $service,
            [
                'airtime',
                'data',
                'cable',
                'electricity',
                'epin',
            ],
            true
        );
    }

    /**
     * Purchase Airtime.
     */
    public function purchaseAirtime(array $data): array
    {
        $serviceId = match (
            strtolower($data['network'] ?? '')
        ) {
            'mtn' => 'mtn',
            'airtel' => 'airtel',
            'glo' => 'glo',
            '9mobile' => 'etisalat',
            'etisalat' => 'etisalat',
            default => throw new RuntimeException(
                'Unsupported network for VTpass.'
            ),
        };

        $payload = [
            'request_id' => $this->generateRequestId(),

            'serviceID' => $serviceId,

            'amount' => $data['amount'],

            'phone' => $data['phone'],
        ];

        return $this->post('/pay', $payload);
    }

    /**
     * Purchase Data.
     *
     * This will be completed when we connect
     * the DataController to the provider.
     */
    public function purchaseData(array $data): array
    {
        throw new RuntimeException(
            'VTpass data integration has not been connected yet.'
        );
    }

    /**
     * Purchase Cable subscription.
     */
    public function purchaseCable(array $data): array
    {
        throw new RuntimeException(
            'VTpass cable integration has not been connected yet.'
        );
    }

    /**
     * Purchase Electricity.
     */
    public function purchaseElectricity(array $data): array
    {
        throw new RuntimeException(
            'VTpass electricity integration has not been connected yet.'
        );
    }

    /**
     * Purchase E-PIN.
     */
    public function purchaseEpin(array $data): array
    {
        throw new RuntimeException(
            'VTpass E-PIN integration has not been connected yet.'
        );
    }

    /**
     * Check transaction status.
     */
    public function checkTransaction(
        string $reference
    ): array {
        return $this->post('/requery', [
            'request_id' => $reference,
        ]);
    }

    /**
     * Generate VTpass request ID.
     *
     * VTpass requires the first 12 characters
     * to represent Africa/Lagos date and time.
     */
    protected function generateRequestId(): string
    {
        return now('Africa/Lagos')
            ->format('YmdHi')
            . Str::lower(Str::random(20));
    }

    /**
     * Send POST request to VTpass.
     */
    protected function post(
        string $endpoint,
        array $payload
    ): array {
        if (
            empty($this->apiKey) ||
            empty($this->secretKey)
        ) {
            throw new RuntimeException(
                'VTpass API credentials are not configured.'
            );
        }

        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->withHeaders([
                'api-key' => $this->apiKey,
                'secret-key' => $this->secretKey,
            ])
            ->post(
                $this->baseUrl . ltrim($endpoint, '/'),
                $payload
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'VTpass API request failed with HTTP status '
                . $response->status()
                . '.'
            );
        }

        return $response->json() ?? [];
    }
}