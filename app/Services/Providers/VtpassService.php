<?php

namespace App\Services\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class VtpassService implements ProviderInterface
{
    private string $baseUrl;
    private ?string $apiKey;
    private ?string $publicKey;
    private ?string $secretKey;
    private int $timeout;




    public function __construct(
    ?array $credentials = null,
    ?string $baseUrl = null,
    ?int $timeout = null
) {
    $credentials ??= [
        'api_key' => config('services.vtpass.api_key'),
        'public_key' => config('services.vtpass.public_key'),
        'api_secret' => config('services.vtpass.secret_key'),
    ];

    $this->baseUrl = rtrim(
        $baseUrl ?? (string) config(
            'services.vtpass.base_url',
            'https://sandbox.vtpass.com/api'
        ),
        '/'
    );

    $this->apiKey = $credentials['api_key'] ?? null;
    $this->publicKey = $credentials['public_key'] ?? null;
    $this->secretKey = $credentials['api_secret'] ?? null;

    $this->timeout = $timeout
        ?? (int) config('vtu.providers.vtpass.timeout', 45);
}


    public function name(): string { return 'vtpass'; }

    public function isAvailable(): bool
    {
        return $this->isConfigured();
    }

    public function isConfigured(): bool
    {
        return filled($this->apiKey) && filled($this->secretKey)
            && str_starts_with($this->baseUrl, 'https://');
    }

    public function getDataPlans(string $serviceId = 'mtn-data'): array
    {
        $this->ensureCatalogueConfigured();

        $response = Http::connectTimeout(10)->timeout($this->timeout)->acceptJson()
            ->withHeaders(['api-key' => $this->apiKey, 'public-key' => $this->publicKey])
            ->get($this->baseUrl . '/service-variations', ['serviceID' => $serviceId]);

        if (!$response->successful()) {
            throw new RuntimeException('VTpass plan catalogue request failed (HTTP '.$response->status().').');
        }
        $json = $response->json();
        $variations = data_get($json, 'content.variations');
        if (!is_array($variations)) {
            throw new RuntimeException('VTpass returned an unexpected data-plan catalogue.');
        }
        return $variations;
    }

    public function getDataPlanCost(array $plan): ?float
    {
        if (($plan['provider'] ?? null) !== $this->name() || !is_numeric($plan['provider_price'] ?? null)) return null;
        $price = (float) $plan['provider_price'];
        return $price > 0 ? $price : null;
    }

    public function generateRequestId(): string
    {
        return now('Africa/Lagos')->format('YmdHi') . Str::lower(Str::random(20));
    }

    public function purchaseData(array $plan, string $phoneNumber, string $reference): array
    {
        $this->ensureConfigured();
        $variationCode = trim((string) ($plan['variation_id'] ?? ''));
        if ($variationCode === '') throw new RuntimeException('VTpass variation code is missing for this data plan.');
        if (!preg_match('/^0[7-9][0-1][0-9]{8}$/', $phoneNumber)) throw new RuntimeException('The recipient phone number is invalid.');

        $requestId = (string) ($plan['_provider_request_id'] ?? $this->generateRequestId());
        $payload = [
            'request_id' => $requestId,
            'serviceID' => 'mtn-data',
            'billersCode' => $phoneNumber,
            'variation_code' => $variationCode,
            'phone' => $phoneNumber,
        ];
        // VTpass prices data bundles from variation_code; amount is deliberately omitted.
        try {
            $response = $this->post('/pay', $payload);
        } catch (ConnectionException $e) {
            // The caller must leave the transaction pending and reconcile using this same request ID.
            throw $e;
        }
        return [
            'provider' => $this->name(),
            'request_id' => $requestId,
            'provider_reference' => $requestId,
            'code' => (string) data_get($response, 'code', ''),
            'provider_status' => strtolower((string) (data_get($response, 'content.transactions.status') ?? '')),
            'outcome' => $this->classify($response),
            'response' => $response,
        ];
    }

    public function checkTransaction(string $reference): array
    {
        $this->ensureConfigured();
        $response = $this->post('/requery', ['request_id' => $reference]);

        // VTpass returns the original request reference as top-level requestId.
        // Never substitute our requested reference for the provider's response.
        $returnedReference = trim((string) data_get($response, 'requestId', ''));
        $referenceVerified = $returnedReference !== ''
            && hash_equals($reference, $returnedReference);

        $code = (string) data_get($response, 'code', '');
        $providerStatus = strtolower(
            (string) (data_get($response, 'content.transactions.status') ?? '')
        );

        // An unbound response is never allowed to resolve or refund a purchase.
        $outcome = $referenceVerified
            ? $this->classify($response)
            : 'unknown';

        return [
            'provider' => $this->name(),
            'request_id' => $reference,
            'provider_reference' => $returnedReference !== '' ? $returnedReference : null,
            'reference_verified' => $referenceVerified,
            'code' => $code,
            'provider_status' => $providerStatus,
            'outcome' => $outcome,
            'response' => $response,
        ];
    }

    public function purchaseAirtime(array $data): array
    {
        $network = strtolower((string) ($data['network'] ?? ''));
        $serviceId = match ($network) { 'mtn'=>'mtn', 'airtel'=>'airtel', 'glo'=>'glo', '9mobile','etisalat'=>'etisalat', default=>throw new RuntimeException('Unsupported VTpass airtime network.') };
        $requestId = $data['_provider_request_id'] ?? $this->generateRequestId();
        return $this->post('/pay', ['request_id'=>$requestId, 'serviceID'=>$serviceId, 'amount'=>$data['amount'], 'phone'=>$data['phone']]);
    }

    /**
     * Retrieve provider variations for a service.
     */
    public function getServiceVariations(string $serviceId): array
    {
       $this->ensureCatalogueConfigured();

        if (!preg_match('/^[a-z0-9-]+$/', $serviceId)) {
            throw new RuntimeException('Invalid VTpass service ID.');
        }

        $response = Http::connectTimeout(10)->timeout($this->timeout)->acceptJson()
            ->withHeaders([
                'api-key' => $this->apiKey,
                'public-key' => $this->publicKey,
            ])
            ->get($this->baseUrl . '/service-variations', [
                'serviceID' => $serviceId,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'VTpass service catalogue request failed (HTTP '.$response->status().').'
            );
        }

        $json = $response->json();
        $variations = data_get($json, 'content.variations');

        if (!is_array($variations)) {
            throw new RuntimeException('VTpass returned an unexpected service catalogue.');
        }

        return $variations;
    }

    /**
     * Verify a cable smartcard before accepting a subscription.
     */
    public function verifyCable(string $provider, string $smartcardNumber): array
    {
        $serviceId = $this->cableServiceId($provider);

        return $this->verifyBiller($serviceId, $smartcardNumber);
    }

    /**
     * Verify an electricity meter before accepting payment.
     */
    public function verifyElectricity(
        string $disco,
        string $meterNumber,
        string $meterType
    ): array {
        $serviceId = $this->electricityServiceId($disco);
        $meterType = strtolower(trim($meterType));

        if (!in_array($meterType, ['prepaid', 'postpaid'], true)) {
            throw new RuntimeException('Unsupported electricity meter type.');
        }

        return $this->verifyBiller($serviceId, $meterNumber, $meterType);
    }

    /**
     * Verify a VTpass biller.
     */
    private function verifyBiller(
        string $serviceId,
        string $billersCode,
        ?string $type = null
    ): array {
        $this->ensureConfigured();

        $payload = [
            'serviceID' => $serviceId,
            'billersCode' => trim($billersCode),
        ];

        if ($type !== null) {
            $payload['type'] = $type;
        }

        if ($payload['billersCode'] === '') {
            throw new RuntimeException('The customer or meter number is required.');
        }

        $response = Http::connectTimeout(10)->timeout($this->timeout)->acceptJson()
            ->withHeaders([
                'api-key' => $this->apiKey,
                'secret-key' => $this->secretKey,
            ])
            ->post($this->baseUrl . '/merchant-verify', $payload);

        $json = $response->json();

        if (!$response->successful() || !is_array($json)) {
            throw new RuntimeException(
                'VTpass customer verification could not be completed.'
            );
        }

        if ((string) data_get($json, 'code') !== '000') {
            throw new RuntimeException(
                'VTpass could not verify this customer or meter. Provider code: '
                . (string) data_get($json, 'code', 'unknown')
            );
        }

        return $json;
    }

    /**
     * Submit a cable bouquet change.
     */
    public function purchaseCable(array $data): array
    {
        $serviceId = $this->cableServiceId((string) ($data['provider'] ?? ''));
        $variationCode = trim((string) ($data['variation_code'] ?? ''));
        $smartcard = trim((string) ($data['smartcard_number'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($variationCode === '' || $smartcard === '' || $phone === '') {
            throw new RuntimeException(
                'Cable purchase requires a variation code, smartcard number and phone number.'
            );
        }

        $requestId = (string) ($data['_provider_request_id'] ?? $this->generateRequestId());

        return $this->submitPurchase([
            'request_id' => $requestId,
            'serviceID' => $serviceId,
            'billersCode' => $smartcard,
            'variation_code' => $variationCode,
            'phone' => $phone,
            'subscription_type' => 'change',
            'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
        ], $requestId);
    }

    /**
     * Submit an electricity payment.
     */
    public function purchaseElectricity(array $data): array
    {
        $serviceId = $this->electricityServiceId((string) ($data['disco'] ?? ''));
        $meterType = strtolower(trim((string) ($data['meter_type'] ?? '')));
        $meterNumber = trim((string) ($data['meter_number'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $amount = $data['amount'] ?? null;

        if (!in_array($meterType, ['prepaid', 'postpaid'], true)) {
            throw new RuntimeException('Unsupported electricity meter type.');
        }

        if ($meterNumber === '' || $phone === '' || !is_numeric($amount) || (float) $amount <= 0) {
            throw new RuntimeException('Electricity purchase details are incomplete.');
        }

        $requestId = (string) ($data['_provider_request_id'] ?? $this->generateRequestId());

        return $this->submitPurchase([
            'request_id' => $requestId,
            'serviceID' => $serviceId,
            'billersCode' => $meterNumber,
            'variation_code' => $meterType,
            'amount' => number_format((float) $amount, 2, '.', ''),
            'phone' => $phone,
        ], $requestId);
    }

    /**
     * Submit an educational PIN purchase using a catalogue variation.
     */
    public function purchaseEpin(array $data): array
    {
        $serviceId = trim((string) ($data['service_id'] ?? ''));
        $variationCode = trim((string) ($data['variation_code'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $quantity = (int) ($data['quantity'] ?? 1);

        $allowedServices = ['waec', 'waec-registration'];

        if (!in_array($serviceId, $allowedServices, true)) {
            throw new RuntimeException('Unsupported VTpass educational PIN service.');
        }

        if ($variationCode === '' || $phone === '' || $quantity < 1 || $quantity > 20) {
            throw new RuntimeException('EPIN purchase details are incomplete.');
        }

        $requestId = (string) ($data['_provider_request_id'] ?? $this->generateRequestId());

        return $this->submitPurchase([
            'request_id' => $requestId,
            'serviceID' => $serviceId,
            'variation_code' => $variationCode,
            'quantity' => $quantity,
            'phone' => $phone,
        ], $requestId);
    }

    /**
     * Submit a purchase and normalize its provider outcome.
     */
    private function submitPurchase(array $payload, string $requestId): array
    {
        $this->ensureConfigured();

        try {
            $response = $this->post('/pay', $payload);
        } catch (ConnectionException $exception) {
            // Keep the source transaction pending and requery this same request ID.
            throw $exception;
        }

        return [
            'provider' => $this->name(),
            'request_id' => $requestId,
            'provider_reference' => $requestId,
            'code' => (string) data_get($response, 'code', ''),
            'provider_status' => strtolower(
                (string) data_get($response, 'content.transactions.status', '')
            ),
            'outcome' => $this->classify($response),
            'response' => $response,
        ];
    }

    private function cableServiceId(string $provider): string
    {
        return match (strtolower(trim($provider))) {
            'dstv' => 'dstv',
            'gotv' => 'gotv',
            'startimes' => 'startimes',
            default => throw new RuntimeException('Unsupported VTpass cable provider.'),
        };
    }

    private function electricityServiceId(string $disco): string
    {
        return match (strtoupper(trim($disco))) {
            'IBEDC' => 'ibadan-electric',
            'IKEDC' => 'ikeja-electric',
            'EKEDC' => 'eko-electric',
            'AEDC' => 'abuja-electric',
            'JED' => 'jos-electric',
            'KEDCO' => 'kano-electric',
            default => throw new RuntimeException(
                'This electricity distributor has not yet been verified for VTpass.'
            ),
        };
    }

    private function classify(array $response): string
    {
        $code = (string) data_get($response, 'code', '');
        $status = strtolower(
            (string) (data_get($response, 'content.transactions.status') ?? '')
        );

        if ($code === '000' && $status === 'delivered') {
            return 'delivered';
        }

        if ($code === '091') {
            return 'failed';
        }

        if (
            $code === '016'
            && in_array($status, ['failed', 'reversed'], true)
        ) {
            return 'failed';
        }

        if (
            in_array($status, ['initiated', 'pending', 'processing'], true)
            || in_array($code, ['099', '044', '089', '083'], true)
            || $code === '000'
        ) {
            return 'pending';
        }

        return 'unknown';
    }

    private function post(string $path, array $payload): array
    {
        $response = Http::connectTimeout(10)->timeout($this->timeout)->acceptJson()
            ->withHeaders(['api-key'=>$this->apiKey, 'secret-key'=>$this->secretKey])
            ->post($this->baseUrl . $path, $payload);
        $json = $response->json();
        if (!$response->successful()) {
            return ['http_status'=>$response->status(), 'transport_successful'=>false, 'body'=>is_array($json) ? $json : $response->body()];
        }
        if (!is_array($json)) throw new RuntimeException('VTpass returned a non-JSON response.');
        return $json;
    }

    private function ensureCatalogueConfigured(): void
    {
        if (
            !filled($this->apiKey)
            || !filled($this->publicKey)
            || !str_starts_with($this->baseUrl, 'https://')
        ) {
            throw new RuntimeException(
                'VTpass API key and public key are not configured.'
            );
        }
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) throw new RuntimeException('VTpass API credentials are not configured.');
    }
}
