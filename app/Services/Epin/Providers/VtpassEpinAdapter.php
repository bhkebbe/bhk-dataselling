<?php

namespace App\Services\Epin\Providers;

use App\Models\ApiProvider;
use App\Models\EpinSupplierProductMapping;
use App\Models\EpinSupplierPurchase;
use App\Services\Epin\Contracts\EpinSupplierInterface;
use App\Services\Providers\VtpassService;
use Illuminate\Http\Client\ConnectionException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class VtpassEpinAdapter implements EpinSupplierInterface
{
    private readonly VtpassService $service;

    private readonly array $credentials;

    public function __construct(
        private readonly ApiProvider $provider,
        ?int $timeout = null
    ) {
        $this->credentials = is_array($provider->credentials)
            ? $provider->credentials
            : [];

        $baseUrl = rtrim((string) $provider->api_base_url, '/');

        if (!str_starts_with($baseUrl, 'https://')) {
            throw new RuntimeException('VTpass requires an HTTPS API URL.');
        }

        $this->service = new VtpassService(
            [
                'api_key' => $this->credentials['api_key'] ?? null,
                'public_key' => $this->credentials['public_key'] ?? null,
                'api_secret' => $this->credentials['api_secret'] ?? null,
            ],
            $baseUrl,
            $timeout ?? (int) config('vtu.providers.vtpass.timeout', 45)
        );
    }

    public function getCatalogue(): array
    {
        $this->assertProviderEnabled();

        $catalogue = [];

        foreach (['waec', 'waec-registration'] as $serviceCode) {
            $variations = $this->service->getServiceVariations($serviceCode);

            foreach ($variations as $variation) {
                if (!is_array($variation)) {
                    continue;
                }

                $variationCode = trim(
                    (string) ($variation['variation_code'] ?? '')
                );

                $name = trim(
                    (string) ($variation['name'] ?? $variation['variation_name'] ?? '')
                );

                $amount = $variation['variation_amount'] ?? null;

                if (
                    $variationCode === ''
                    || $name === ''
                    || !is_numeric($amount)
                    || (float) $amount <= 0
                ) {
                    continue;
                }

                $catalogue[] = [
                    'supplier_product_code' => $variationCode,
                    'supplier_service_code' => $serviceCode,
                    'supplier_variation_code' => $variationCode,
                    'supplier_product_name' => $name,
                    'unit_cost' => (float) $amount,
                    'currency' => 'NGN',
                ];
            }
        }

        return $catalogue;
    }

    public function purchase(
        EpinSupplierProductMapping $mapping,
        int $quantity,
        string $requestId
    ): array {
        $this->assertProviderEnabled();

        if (
            (int) $mapping->provider_id !== (int) $this->provider->id
            || !$mapping->is_active
        ) {
            throw new InvalidArgumentException(
                'The VTpass supplier mapping is invalid or inactive.'
            );
        }

        $serviceCode = trim((string) $mapping->supplier_service_code);
        $variationCode = trim(
            (string) (
                $mapping->supplier_variation_code
                ?: $mapping->supplier_product_code
            )
        );

        if (!in_array($serviceCode, ['waec', 'waec-registration'], true)) {
            throw new InvalidArgumentException(
                'The mapped VTpass educational service is not supported.'
            );
        }

        if ($variationCode === '') {
            throw new InvalidArgumentException(
                'The VTpass variation code is missing.'
            );
        }

        if ($quantity < 1 || $quantity > 20) {
            throw new InvalidArgumentException(
                'VTpass E-PIN purchase quantity must be between 1 and 20.'
            );
        }

        if ($requestId === '' || strlen($requestId) > 100) {
            throw new InvalidArgumentException(
                'The persisted supplier request ID is invalid.'
            );
        }

        $phone = trim((string) ($this->credentials['epin_phone'] ?? ''));

        if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
            throw new RuntimeException(
                'The dedicated VTpass E-PIN business phone is not configured correctly.'
            );
        }

        try {
            $result = $this->service->purchaseEpin([
                'service_id' => $serviceCode,
                'variation_code' => $variationCode,
                'quantity' => $quantity,
                'phone' => $phone,
                '_provider_request_id' => $requestId,
            ]);
        } catch (ConnectionException) {
            return [
                'provider' => 'vtpass',
                'outcome' => 'unknown',
                'request_id' => $requestId,
                'provider_reference' => null,
                'provider_status' => 'connection_unknown',
                'pins' => [],
                'recovery_required' => false,
                'safe_response' => [],
            ];
        }

        $response = is_array($result['response'] ?? null)
            ? $result['response']
            : [];

        return $this->normalizeResult(
            $response,
            $requestId,
            $quantity,
            false
        );
    }

    public function reconcile(EpinSupplierPurchase $purchase): array
    {
        if ((int) $purchase->provider_id !== (int) $this->provider->id) {
            throw new InvalidArgumentException(
                'The supplier purchase does not belong to this VTpass provider.'
            );
        }

        $requestId = trim((string) $purchase->request_id);

        if ($requestId === '') {
            throw new InvalidArgumentException(
                'The original VTpass request ID is missing.'
            );
        }

        try {
            $result = $this->service->checkTransaction($requestId);
        } catch (ConnectionException) {
            return [
                'provider' => 'vtpass',
                'outcome' => 'unknown',
                'request_id' => $requestId,
                'provider_reference' => null,
                'provider_status' => 'reconciliation_connection_unknown',
                'pins' => [],
                'reference_verified' => false,
                'recovery_required' => false,
                'safe_response' => [],
            ];
        }

        $response = is_array($result['response'] ?? null)
            ? $result['response']
            : [];

        if (($result['reference_verified'] ?? false) !== true) {
            return [
                'provider' => 'vtpass',
                'outcome' => 'unknown',
                'request_id' => $requestId,
                'provider_reference' => null,
                'provider_status' => 'unverified_reference',
                'pins' => [],
                'reference_verified' => false,
                'recovery_required' => false,
                'safe_response' => $this->safeResponse($response),
            ];
        }

        $normalized = $this->normalizeResult(
            $response,
            $requestId,
            (int) $purchase->quantity_requested,
            true
        );

        $normalized['reference_verified'] = true;

        return $normalized;
    }

    private function normalizeResult(
        array $response,
        string $requestId,
        int $quantity,
        bool $reconciliation
    ): array {
        $httpStatus = $response['http_status'] ?? null;
        $transportFailed = ($response['transport_successful'] ?? true) === false;

        $status = strtolower(trim(
            (string) data_get($response, 'content.transactions.status', '')
        ));

        $code = trim((string) ($response['code'] ?? ''));

        $returnedReference = trim((string) (
            $response['requestId']
            ?? $response['request_id']
            ?? ''
        ));

        $providerReference = $returnedReference !== ''
            ? $returnedReference
            : null;

        $referenceMatches = $returnedReference !== ''
            && hash_equals($requestId, $returnedReference);

        $pins = $this->extractCards($response);

        $base = [
            'provider' => 'vtpass',
            'request_id' => $requestId,
            'provider_reference' => $providerReference,
            'reference_verified' => $referenceMatches,
            'provider_status' => $status !== '' ? $status : 'unknown',
            'provider_code' => $code,
            'http_status' => $httpStatus,
            'pins' => [],
            'recovery_required' => false,
            'safe_response' => $this->safeResponse($response),
        ];

        if ($transportFailed) {
            return array_merge($base, ['outcome' => 'unknown']);
        }

        if (!$referenceMatches) {
            return array_merge($base, [
                'outcome' => 'unknown',
                'pins' => [],
                'provider_reference' => null,
                'reference_verified' => false,
            ]);
        }

        if ($status === 'delivered') {
            if (count($pins) !== $quantity) {
                return array_merge($base, [
                    'outcome' => 'unknown',
                    'recovery_required' => true,
                    'provider_status' => 'delivered_without_complete_pin_data',
                ]);
            }

            return array_merge($base, [
                'outcome' => 'delivered',
                'pins' => $pins,
            ]);
        }

        if (
            in_array($status, ['failed', 'reversed'], true)
            || in_array($code, ['016', '091'], true)
        ) {
            return array_merge($base, ['outcome' => 'failed']);
        }

        if (in_array($status, ['pending', 'processing', 'initiated'], true)) {
            return array_merge($base, ['outcome' => 'pending']);
        }

        return array_merge($base, ['outcome' => 'unknown']);
    }

    private function extractCards(array $response): array
    {
        $cards = data_get($response, 'content.cards', []);

        if (!is_array($cards)) {
            return [];
        }

        $pins = [];

        foreach ($cards as $card) {
            if (!is_array($card)) {
                continue;
            }

            $pin = trim((string) ($card['Pin'] ?? $card['pin'] ?? ''));
            $serial = trim((string) ($card['Serial'] ?? $card['serial'] ?? ''));

            if ($pin === '' || $serial === '') {
                continue;
            }

            $pins[] = [
                'pin' => $pin,
                'serial' => $serial,
            ];
        }

        return $pins;
    }

    private function safeResponse(array $response): array
    {
        $sensitiveKeys = [
            'pin',
            'pins',
            'serial',
            'serialnumber',
            'serialno',
            'token',
            'tokens',
            'purchasedcode',
            'card',
            'cards',
            'password',
            'secret',
            'apikey',
            'authorization',
        ];

        $sanitize = function (array $data) use (&$sanitize, $sensitiveKeys): array {
            foreach ($data as $key => $value) {
                $normalizedKey = strtolower(
                    str_replace(['_', '-', ' '], '', (string) $key)
                );

                if (in_array($normalizedKey, $sensitiveKeys, true)) {
                    unset($data[$key]);
                    continue;
                }

                if (is_array($value)) {
                    $data[$key] = $sanitize($value);
                } elseif (is_string($value) && strlen($value) > 500) {
                    $data[$key] = substr($value, 0, 500);
                }
            }

            return $data;
        };

        return $sanitize($response);
    }

    private function assertProviderEnabled(): void
    {
        if (strtolower((string) $this->provider->code) !== 'vtpass') {
            throw new InvalidArgumentException(
                'The selected API provider is not VTpass.'
            );
        }

        if (!$this->provider->is_enabled) {
            throw new RuntimeException('The VTpass provider is disabled.');
        }
    }
}
