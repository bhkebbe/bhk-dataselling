<?php

namespace App\Services\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class SmeApiService implements ProviderInterface
{
    private string $baseUrl;

    private ?string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            (string) config(
                'services.smeapi.url',
                'https://smeapi.com.ng/api'
            ),
            '/'
        );

        $key = config('services.smeapi.key');

        $this->apiKey = is_string($key)
            ? trim($key)
            : null;
    }

    /**
     * Return the provider's internal name.
     */
    public function name(): string
    {
        return 'smeapi';
    }

    /**
     * Check whether provider configuration is available.
     *
     * This does not confirm API connectivity or purchase readiness.
     */
    public function isAvailable(): bool
    {
        return $this->isConfigured();
    }

    /**
     * Check whether the API configuration is valid.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey)
            && $this->apiKey !== 'YOUR_SME_API_KEY'
            && filter_var(
                $this->baseUrl,
                FILTER_VALIDATE_URL
            ) !== false
            && strtolower(
                (string) parse_url(
                    $this->baseUrl,
                    PHP_URL_SCHEME
                )
            ) === 'https';
    }

    /**
     * Map application network names to provider IDs.
     *
     * Verify these mappings against current SME API documentation
     * before enabling live airtime purchases.
     */
    public function networkId(string $network): int
    {
        return match (strtolower(trim($network))) {
            'mtn' => 1,
            'airtel' => 2,
            'glo' => 3,
            '9mobile', 'etisalat' => 4,

            default => throw new InvalidArgumentException(
                'Unsupported network for SME API.'
            ),
        };
    }
    
    
    
    
    
/**
 * Retrieve the authenticated SMEAPI account and wallet information.
 * This is a read-only request; it does not make a purchase.
 *
 * @throws ConnectionException
 */
public function getWalletBalance(): array
{
    $this->ensureConfigured();

    $response = Http::acceptJson()
        ->withHeaders($this->authorizationHeaders())
        ->connectTimeout(10)
        ->timeout(30)
        ->get($this->baseUrl . '/user/');

    return $this->formatResponse($response);
}


    /**
     * Retrieve the provider's data-plan catalogue.
     *
     * This method does not make a purchase.
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
     
     
     
     
    public function getDataPlans(): array
    {
        $this->ensureConfigured();

        $response = Http::acceptJson()
            ->withHeaders($this->authorizationHeaders())
            ->connectTimeout(10)
            ->timeout(30)
            ->get($this->baseUrl . '/dataplans/');

        if (!$response->successful()) {
            Log::warning(
                'SME API data-plan request failed.',
                [
                    'http_status' => $response->status(),
                ]
            );

            throw new RuntimeException(
                'SME API data-plan request failed. HTTP status: '
                . $response->status()
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'SME API returned an unexpected data-plan response.'
            );
        }

        return $data;
    }

    /**
     * Return the locally synchronised provider cost.
     *
     * This is a stored price snapshot, not a live price lookup.
     */
    public function getDataPlanCost(array $plan): ?float
    {
        if (
            strtolower(
                (string) ($plan['provider'] ?? '')
            ) !== $this->name()
        ) {
            return null;
        }

        if (!is_numeric($plan['provider_price'] ?? null)) {
            return null;
        }

        $price = (float) $plan['provider_price'];

        return $price > 0 ? $price : null;
    }

    /**
     * Purchase airtime through SME API.
     *
     * The caller must verify fulfilment before marking a transaction
     * successful.
     *
     * @throws ConnectionException
     */
    public function purchaseAirtime(
        string $network,
        float $amount,
        string $phone,
        string $reference
    ): array {
        if (!is_finite($amount) || $amount <= 0) {
            throw new InvalidArgumentException(
                'A valid airtime amount is required.'
            );
        }

        $this->validatePurchaseInputs($phone, $reference);

        return $this->sendPurchase('/airtime/', [
            'network' => $this->networkId($network),
            'amount' => $amount,
            'phone' => trim($phone),
            'ref' => trim($reference),
            'ported_number' => 'false',
        ]);
    }

    /**
     * Purchase data through SME API.
     *
     * Expected plan attributes:
     * - provider: smeapi
     * - variation_id: provider's actual data-plan ID
     * - network_code: provider network ID
     *
     * Confirm the meaning of network_code against SME API before
     * enabling live purchases.
     *
     * @throws ConnectionException
     */
    public function purchaseData(
        array $plan,
        string $phoneNumber,
        string $reference
    ): array {
        if (
            strtolower(
                (string) ($plan['provider'] ?? '')
            ) !== $this->name()
        ) {
            throw new InvalidArgumentException(
                'This service only supports SME API plans.'
            );
        }

        $planId = filter_var(
            $plan['variation_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $planId === false
            || $planId === null
            || $planId <= 0
        ) {
            throw new InvalidArgumentException(
                'The SME API provider plan ID is invalid.'
            );
        }

        $networkId = filter_var(
            $plan['network_code'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $networkId === false
            || $networkId === null
            || $networkId <= 0
        ) {
            throw new InvalidArgumentException(
                'The SME API network ID is missing or invalid.'
            );
        }

        $this->validatePurchaseInputs(
            $phoneNumber,
            $reference
        );

        return $this->submitDataPurchase(
            $networkId,
            $planId,
            $phoneNumber,
            $reference
        );
    }

    /**
     * Submit a data purchase using provider identifiers.
     *
     * This method sends the supplied network ID directly.
     * It does not convert the ID from a network name.
     *
     * @throws ConnectionException
     */
    public function submitDataPurchase(
        int $networkId,
        int $planId,
        string $phone,
        string $reference
    ): array {
        if ($networkId <= 0) {
            throw new InvalidArgumentException(
                'A valid provider network ID is required.'
            );
        }

        if ($planId <= 0) {
            throw new InvalidArgumentException(
                'A valid provider plan ID is required.'
            );
        }

        $this->validatePurchaseInputs($phone, $reference);

        return $this->sendPurchase('/data/', [
            'network' => $networkId,
            'data_plan' => $planId,
            'phone' => trim($phone),
            'ref' => trim($reference),
            'ported_number' => false,
        ]);
    }



/**
 * Check a transaction's status using its original reference.
 *
 * This method only queries transaction status.
 * It never submits or retries a purchase.
 *
 * @throws ConnectionException
 * @throws RuntimeException
 */
public function checkTransactionStatus(
    string $reference
): array {
    $reference = trim($reference);

    if ($reference === '') {
        throw new InvalidArgumentException(
            'A transaction reference is required.'
        );
    }

    if (strlen($reference) > 255) {
        throw new InvalidArgumentException(
            'The transaction reference is too long.'
        );
    }

    $this->ensureConfigured();

    $response = Http::acceptJson()
        ->asJson()
        ->withHeaders($this->authorizationHeaders())
        ->connectTimeout(10)
        ->timeout(30)
        ->post(
            $this->baseUrl . '/status/',
            ['ref' => $reference]
        );

    return $this->formatResponse($response);
}

    /**
     * Ensure the API configuration is available.
     */


    /**
     * Validate common purchase inputs.
     */
    private function validatePurchaseInputs(
        string $phone,
        string $reference
    ): void {
        $phone = trim($phone);
        $reference = trim($reference);

        if (!preg_match('/^0[7-9][0-1][0-9]{8}$/', $phone)) {
            throw new InvalidArgumentException(
                'A valid Nigerian phone number is required.'
            );
        }

        if ($reference === '' || strlen($reference) > 255) {
            throw new InvalidArgumentException(
                'A valid transaction reference is required.'
            );
        }
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException(
                'SME API is not configured. Check server configuration.'
            );
        }
    }

    /**
     * Return the provider authorization header.
     */
    private function authorizationHeaders(): array
    {
        return [
            'Authorization' => 'Token ' . $this->apiKey,
        ];
    }

    /**
     * Send a purchase request.
     *
     * Do not automatically retry purchases after a timeout or
     * uncertain response without checking the provider transaction.
     *
     * @throws ConnectionException
     */
    private function sendPurchase(
        string $endpoint,
        array $payload
    ): array {
        $this->ensureConfigured();

        $response = Http::acceptJson()
            ->asJson()
            ->withHeaders($this->authorizationHeaders())
            ->connectTimeout(10)
            ->timeout(45)
            ->post(
                $this->baseUrl . $endpoint,
                $payload
            );

        return $this->formatResponse($response);
    }

    /**
     * Return the raw HTTP and provider response.
     *
     * An HTTP success response alone does not prove fulfilment.
     */
    private function formatResponse(Response $response): array
    {
        return [
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'body' => $response->json(),
        ];
    }
}
