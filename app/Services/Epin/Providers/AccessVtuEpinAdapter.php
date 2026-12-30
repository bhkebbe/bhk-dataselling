<?php

namespace App\Services\Epin\Providers;

use App\Models\ApiProvider;
use App\Models\EpinSupplierProductMapping;
use App\Models\EpinSupplierPurchase;
use App\Services\Epin\Contracts\EpinSupplierInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class AccessVtuEpinAdapter implements EpinSupplierInterface
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;

    public function __construct(
        private readonly ApiProvider $provider,
        ?int $timeout = null
    ) {
        $this->baseUrl = rtrim(
            trim((string) $this->provider->api_base_url),
            '/'
        );

        $credentials = $this->provider->credentials;

        $this->apiKey = is_array($credentials)
            ? trim((string) (
                $credentials['api_key']
                ?? $credentials['key']
                ?? ''
            ))
            : '';

        $this->timeout = $timeout ?? 45;

        if (
            strtolower((string) $this->provider->code) !== 'accessvtu'
            || !filter_var($this->baseUrl, FILTER_VALIDATE_URL)
            || strtolower((string) parse_url($this->baseUrl, PHP_URL_SCHEME)) !== 'https'
            || $this->apiKey === ''
        ) {
            throw new RuntimeException(
                'AccessVTU E-PIN provider configuration is incomplete or invalid.'
            );
        }
    }

    public function getCatalogue(): array
    {
        $response = $this->request('GET', '/get-exam');

        if (!$response['http_successful']) {
            throw new RuntimeException(
                'AccessVTU exam catalogue request failed.'
            );
        }

        $body = $response['body'];

        if (array_is_list($body)) {
            $items = $body;
        } else {
            if (strtolower((string) ($body['status'] ?? '')) !== 'success') {
                throw new RuntimeException(
                    'AccessVTU returned an unsuccessful exam catalogue response.'
                );
            }

            $items = $body['data'] ?? $body['exams'] ?? null;
        }

        if (!is_array($items)) {
            throw new RuntimeException(
                'AccessVTU returned an invalid exam catalogue structure.'
            );
        }

        $catalogue = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $id = trim((string) ($item['id'] ?? ''));
            $name = trim((string) ($item['name'] ?? ''));
            $price = $this->validMoney($item['price'] ?? null);

            if (
                $id === ''
                || !ctype_digit($id)
                || (int) $id <= 0
                || $name === ''
                || $price === null
            ) {
                continue;
            }

            $catalogue[] = [
                'supplier_product_code' => $id,
                'supplier_product_name' => $name,
                'unit_cost' => $price,
                'currency' => 'NGN',
            ];
        }

        if ($catalogue === []) {
            throw new RuntimeException(
                'AccessVTU returned no valid exam catalogue entries.'
            );
        }

        return $catalogue;
    }

    public function purchase(
        EpinSupplierProductMapping $mapping,
        int $quantity,
        string $requestId
    ): array {
        $this->assertMapping($mapping);

        if ($quantity < 1) {
            throw new InvalidArgumentException(
                'AccessVTU E-PIN quantity must be at least 1.'
            );
        }

        $requestId = trim($requestId);

        if (
            $requestId === ''
            || strlen($requestId) > 100
        ) {
            throw new InvalidArgumentException(
                'A valid AccessVTU request ID of at most 100 characters is required.'
            );
        }

        $examId = trim((string) $mapping->supplier_product_code);

        if ($examId === '' || !ctype_digit($examId) || (int) $examId <= 0) {
            throw new InvalidArgumentException(
                'The mapped AccessVTU exam ID is invalid.'
            );
        }

        try {
            $result = $this->request('POST', '/exam', [
                'exam' => (int) $examId,
                'quantity' => $quantity,
                'request-id' => $requestId,
            ]);
        } catch (ConnectionException) {
            return [
                'provider' => 'accessvtu',
                'request_id' => $requestId,
                'provider_reference' => null,
                'outcome' => 'unknown',
                'reference_verified' => false,
                'provider_status' => null,
                'quantity_requested' => $quantity,
                'quantity_received' => 0,
                'pins' => [],
                'response' => null,
                'error' => 'connection_outcome_unknown',
            ];
        }

        $body = $result['body'];

        $providerReference = $this->extractReference($body);
        $referenceMatches = $providerReference !== null
            && hash_equals($requestId, $providerReference);

        $status = strtolower(trim((string) (
            $body['Status'] ?? $body['status'] ?? ''
        )));

        $pins = $this->extractPins($body);
        $verifiedPins = $referenceMatches ? $pins : [];
        $received = count($verifiedPins);

        $outcome = 'unknown';

        if (
            $result['http_successful']
            && $status === 'successful'
            && $referenceMatches
            && $received === $quantity
        ) {
            $outcome = 'delivered';
        } elseif (
            $result['http_successful']
            && $status === 'failed'
            && $referenceMatches
        ) {
            $outcome = 'failed';
        } elseif (
            $result['http_successful']
            && in_array($status, ['pending', 'processing', 'initiated'], true)
            && $referenceMatches
        ) {
            $outcome = 'pending';
        }

        return [
            'provider' => 'accessvtu',
            'request_id' => $requestId,
            'provider_reference' => $referenceMatches
                ? $providerReference
                : null,
            'reference_verified' => $referenceMatches,
            'outcome' => $outcome,
            'provider_status' => $status,
            'quantity_requested' => $quantity,
            'quantity_received' => $received,
            'unit_cost' => $this->validMoney($body['amount'] ?? null),
            'pins' => $verifiedPins,
            'response' => $this->safeResponse($body),
            'http_status' => $result['http_status'],
        ];
    }

    public function reconcile(EpinSupplierPurchase $purchase): array
    {
        if ((int) $purchase->provider_id !== (int) $this->provider->id) {
            throw new InvalidArgumentException(
                'The supplier purchase does not belong to this provider.'
            );
        }

        $reference = trim((string) (
            $purchase->provider_reference ?: $purchase->request_id
        ));

        if ($reference === '' || strlen($reference) > 255) {
            throw new InvalidArgumentException(
                'The supplier purchase has no valid reconciliation reference.'
            );
        }

        try {
            $result = $this->request(
                'GET',
                '/transaction/' . rawurlencode($reference)
            );
        } catch (ConnectionException) {
            return [
                'provider' => 'accessvtu',
                'request_id' => $purchase->request_id,
                'provider_reference' => $reference,
                'outcome' => 'unknown',
                'reference_verified' => false,
                'pins' => [],
                'response' => null,
                'error' => 'reconciliation_connection_unknown',
            ];
        }

        $body = $result['body'];
        $returnedReference = $this->extractReference($body);

        $referenceVerified = $result['http_successful']
            && $returnedReference !== null
            && hash_equals($reference, $returnedReference);

        $status = strtolower(trim((string) (
            $body['Status']
            ?? data_get($body, 'data.Status')
            ?? data_get($body, 'transaction.Status')
            ?? ''
        )));

        $pins = $this->extractPins($body);
        $expectedQuantity = (int) $purchase->quantity_requested;

        $outcome = 'unknown';

        if ($referenceVerified) {
            if (
                $status === 'successful'
                && count($pins) === $expectedQuantity
            ) {
                $outcome = 'delivered';
            } elseif ($status === 'failed') {
                $outcome = 'failed';
            } elseif (in_array(
                $status,
                ['pending', 'processing', 'initiated', 'in_progress'],
                true
            )) {
                $outcome = 'pending';
            }
        }

        return [
            'provider' => 'accessvtu',
            'request_id' => $purchase->request_id,
            'provider_reference' => $returnedReference,
            'outcome' => $outcome,
            'provider_status' => $status,
            'reference_verified' => $referenceVerified,
            'quantity_requested' => $expectedQuantity,
            'quantity_received' => count($pins),
            'pins' => $pins,
            'response' => $this->safeResponse($body),
            'http_status' => $result['http_status'],
            'checked_at' => now()->toIso8601String(),
        ];
    }

    private function assertMapping(
        EpinSupplierProductMapping $mapping
    ): void {
        if (
            !$mapping->exists
            || (int) $mapping->provider_id !== (int) $this->provider->id
            || !$mapping->is_active
        ) {
            throw new InvalidArgumentException(
                'The AccessVTU supplier mapping is invalid or inactive.'
            );
        }
    }

    private function request(
        string $method,
        string $path,
        ?array $payload = null
    ): array {
        $http = Http::acceptJson()
            ->withHeaders([
                'Authorization' => 'Token ' . $this->apiKey,
            ])
            ->connectTimeout(10)
            ->timeout($this->timeout);

        $url = $this->baseUrl . $path;

        $response = $method === 'GET'
            ? $http->get($url)
            : $http->asJson()->post($url, $payload ?? []);

        $body = $response->json();

        return [
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'body' => is_array($body) ? $body : [],
        ];
    }

    private function extractReference(array $body): ?string
    {
        $reference = data_get($body, 'request-id')
            ?? data_get($body, 'data.request-id')
            ?? data_get($body, 'transaction.request-id');

        if (!is_string($reference) && !is_numeric($reference)) {
            return null;
        }

        $reference = trim((string) $reference);

        return $reference !== '' && strlen($reference) <= 150
            ? $reference
            : null;
    }

    private function extractPins(array $body): array
    {
        $pins = data_get($body, 'pins')
            ?? data_get($body, 'data.pins')
            ?? data_get($body, 'transaction.pins');

        if (!is_array($pins)) {
            return [];
        }

        $normalized = [];

        foreach ($pins as $item) {
            if (!is_array($item)) {
                continue;
            }

            $pin = trim((string) ($item['pin'] ?? ''));
            $serial = trim((string) ($item['serial'] ?? ''));

            if ($pin === '' || $serial === '') {
                continue;
            }

            $normalized[] = [
                'pin' => $pin,
                'serial' => $serial,
            ];
        }

        return $normalized;
    }

    private function validMoney(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function safeResponse(array $body): array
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
                }
            }

            return $data;
        };

        return $sanitize($body);
    }
}
