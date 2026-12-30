<?php

namespace App\Services\Providers;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class VtuNgService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            config('services.vtu.base_url'),
            '/'
        );
    }

    /**
     * Get available data variations from VTU.ng.
     *
     * This endpoint is public and does not require authentication.
     */
    public function getDataVariations(
        ?string $network = null
    ): array {
        $url = $this->baseUrl . '/api/v2/variations/data';

        $response = Http::timeout(30)
            ->acceptJson()
            ->get($url, array_filter([
                'service_id' => $network,
            ]));

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to retrieve data plans from VTU provider.'
            );
        }

        $json = $response->json();

        if (($json['code'] ?? null) !== 'success') {
            throw new RuntimeException(
                $json['message']
                    ?? 'VTU provider returned an error.'
            );
        }

        return $json['data'] ?? [];
    }

    /**
     * Authenticate with VTU.ng and obtain a JWT token.
     */
    protected function getAccessToken(): string
    {
        $response = Http::timeout(30)
            ->acceptJson()
            ->post(
                $this->baseUrl . '/jwt-auth/v1/token',
                [
                    'username' => config('services.vtu.username'),
                    'password' => config('services.vtu.password'),
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to authenticate with VTU provider.'
            );
        }

        $json = $response->json();

        if (empty($json['token'])) {
            throw new RuntimeException(
                $json['message']
                    ?? 'VTU provider did not return an access token.'
            );
        }

        return $json['token'];
    }

    /**
     * Purchase a data plan through VTU.ng.
     */
    public function purchaseData(
        string $requestId,
        string $phone,
        string $serviceId,
        string $variationId
    ): array {
        $token = $this->getAccessToken();

        $response = Http::timeout(60)
            ->acceptJson()
            ->withToken($token)
            ->post(
                $this->baseUrl . '/api/v2/data',
                [
                    'request_id' => $requestId,
                    'phone' => $phone,
                    'service_id' => $serviceId,
                    'variation_id' => $variationId,
                ]
            );

        $json = $response->json();

        if ($response->failed()) {
            throw new RuntimeException(
                $json['message']
                    ?? 'VTU data purchase request failed.'
            );
        }

        if (($json['code'] ?? null) !== 'success') {
            throw new RuntimeException(
                $json['message']
                    ?? 'VTU provider rejected the data purchase.'
            );
        }

        return $json;
    }
}




