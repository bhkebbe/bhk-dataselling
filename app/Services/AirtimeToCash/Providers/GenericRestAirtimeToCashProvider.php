<?php

namespace App\Services\AirtimeToCash\Providers;

use App\Models\AirtimeToCashProvider;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class GenericRestAirtimeToCashProvider implements AirtimeToCashProviderInterface, AirtimeToCashBalanceProviderInterface
{
    private array $api;

    public function __construct(private readonly AirtimeToCashProvider $provider)
    {
        $configuration = $provider->configuration ?? [];
        $this->api = is_array($configuration)
            ? ($configuration['api'] ?? [])
            : [];

        if (($this->api['enabled'] ?? false) !== true) {
            throw new RuntimeException('Generic REST API integration is not enabled for this provider.');
        }
    }

    public function code(): string
    {
        return strtolower(trim((string) $this->provider->code));
    }

    public function getNetworkDetails(string $network): array
    {
        $networkConfiguration = $this->networkConfiguration($network);
        $endpoint = $this->endpoint('details');

        // Make every configured network-specific value available to
        // endpoint paths, query parameters, headers and request bodies.
        // Reserved network identifiers always use the current network record.
        $variables = array_merge($networkConfiguration, [
            'network' => $network,
            'network_id' => $networkConfiguration['network_id'] ?? null,
            'provider_network_id' => $networkConfiguration['provider_network_id'] ?? null,
        ]);

        $result = $this->send($endpoint, $variables, $networkConfiguration);

        $body = $result['body'];
        $paths = $this->api['response']['details'] ?? [];

        $read = fn (string $key) => $this->readPath(
            $body,
            $paths[$key] ?? null
        );

        return [
            'provider' => $this->code(),
            'network' => $network,
            'http_status' => $result['http_status'],
            'http_successful' => $result['http_successful'],
            'verified' => false,
            'receiving_number' => $this->sanitizeProviderResponse($read('receiving_number_path')),
            'receiving_name' => $this->sanitizeProviderResponse($read('receiving_name_path')),
            'receiving_account' => $this->sanitizeProviderResponse($read('receiving_account_path')),
            'conversion_rate' => $this->sanitizeProviderResponse($read('conversion_rate_path')),
            'minimum_amount' => $this->sanitizeProviderResponse($read('minimum_amount_path')),
            'maximum_amount' => $this->sanitizeProviderResponse($read('maximum_amount_path')),
            'instructions' => $this->sanitizeProviderResponse($read('instructions_path')),
            'details' => $this->sanitizeProviderResponse($body),
            'response' => $this->sanitizeProviderResponse($body),
        ];
    }

    public function submitSwap(array $details): array
    {
        $network = (string) ($details['network'] ?? '');
        $networkConfiguration = $this->networkConfiguration($network);

        $variables = array_merge($networkConfiguration, [
            'network' => $network,
            'phone_number' => $details['phone_number'] ?? '',
            'phone' => $details['phone_number'] ?? '',
            'amount' => $details['amount'] ?? null,
            'airtime_amount' => $details['amount'] ?? null,
            'reference' => $details['reference'] ?? '',
            'customer_reference' => $details['reference'] ?? '',
            'receiving_number' => $details['receiving_number'] ?? '',
            'receiving_phone' => $details['receiving_number'] ?? '',
            'receiving_name' => $details['receiving_name'] ?? '',
            'receiving_account' => $details['receiving_account'] ?? '',
        ]);

        $result = $this->send($this->endpoint('submit'), $variables, $networkConfiguration);
        $referencePath = $this->api['response']['submit_reference_path'] ?? null;
        $providerReference = $this->sanitizeProviderResponse(
            $this->readPath($result['body'], $referencePath)
        );

        $providerStatus = $this->sanitizeProviderResponse(
            $this->readPath(
                $result['body'],
                $this->api['response']['submit_status_path'] ?? null
            )
        );

        return [
            'provider' => $this->code(),
            'provider_reference' => is_scalar($providerReference)
                ? (string) $providerReference
                : null,
            'provider_status' => is_scalar($providerStatus)
                ? $providerStatus
                : null,
            'http_status' => $result['http_status'],
            'http_successful' => $result['http_successful'],
            'verified' => false,
            'message' => 'Submission response received. Final delivery must be confirmed through the configured status endpoint.',
            'response' => $this->sanitizeProviderResponse($result['body']),
        ];
    }

    public function checkSwapStatus(string $providerReference): array
    {
        $providerReference = trim($providerReference);

        if ($providerReference === '') {
            throw new InvalidArgumentException('A provider transaction reference is required.');
        }

        $result = $this->send($this->endpoint('status'), [
            'provider_reference' => $providerReference,
            'reference' => $providerReference,
            'transaction_id' => $providerReference,
        ]);

        $statusPath = $this->api['response']['status_path'] ?? null;
        $providerStatus = $this->readPath($result['body'], $statusPath);

        // Require the provider to return the exact reference being queried.
        $statusReferencePath = $this->api['response']['status_reference_path'] ?? null;
        $responseReference = $this->readPath($result['body'], $statusReferencePath);

        $normalizedReference = is_scalar($responseReference)
            ? trim((string) $responseReference)
            : '';

        $referenceMatches = $normalizedReference !== ''
            && hash_equals($providerReference, $normalizedReference);

        $normalized = is_scalar($providerStatus)
            ? strtolower(trim((string) $providerStatus))
            : '';

        $statuses = $this->api['statuses'] ?? [];
        $successful = $this->normalizeStatuses($statuses['successful'] ?? []);
        $failed = $this->normalizeStatuses($statuses['failed'] ?? []);

        $verified = $result['http_successful']
            && $referenceMatches
            && $normalized !== ''
            && (in_array($normalized, $successful, true)
                || in_array($normalized, $failed, true));

        $safeProviderStatus = $this->sanitizeProviderResponse($providerStatus);
        $receivedAmount = $this->sanitizeProviderResponse(
            $this->readPath(
                $result['body'],
                $this->api['response']['received_amount_path'] ?? null
            )
        );

        return [
            'provider' => $this->code(),
            'provider_reference' => $providerReference,
            'provider_status' => is_scalar($safeProviderStatus)
                ? $safeProviderStatus
                : null,
            'http_status' => $result['http_status'],
            'http_successful' => $result['http_successful'],
            'verified' => $verified,
            'message' => $verified
                ? 'Provider returned a configured final transaction status.'
                : 'Provider response is not a configured, verified final status.',
            'received_amount' => is_numeric($receivedAmount)
                ? $receivedAmount
                : null,
            'response' => $this->sanitizeProviderResponse($result['body']),
        ];
    }

    /**
     * Retrieve the provider wallet balance using a read-only GET endpoint.
     *
     * Configuration:
     * api.endpoints.balance.method = GET
     * api.endpoints.balance.path = provider-specific path
     * api.response.balance.balance_path = JSON response path
     * api.response.balance.currency_path = optional currency response path
     */
    public function getBalance(): array
    {
        $endpoint = $this->api['endpoints']['balance'] ?? null;

        if (! is_array($endpoint) || blank($endpoint['path'] ?? null)) {
            throw new RuntimeException(
                'Provider balance endpoint is not configured.'
            );
        }

        $method = strtoupper((string) ($endpoint['method'] ?? 'GET'));

        if ($method !== 'GET') {
            throw new RuntimeException(
                'Provider balance endpoint must use the read-only GET method.'
            );
        }

        $endpoint['method'] = 'GET';

        $result = $this->send($endpoint, []);

        if (! $result['http_successful']) {
            return [
                'successful' => false,
                'balance' => null,
                'currency' => null,
                'message' => 'Provider balance request failed with HTTP status '
                    . $result['http_status'] . '.',
            ];
        }

        $paths = $this->api['response']['balance'] ?? [];

        if (! is_array($paths) || blank($paths['balance_path'] ?? null)) {
            throw new RuntimeException(
                'Provider balance response mapping is not configured.'
            );
        }

        $balance = $this->readPath(
            $result['body'],
            $paths['balance_path']
        );

        // Monetary precision and range validation are performed by the
        // balance monitor using decimal strings, never floating-point math.
        if (! is_scalar($balance) || ! is_numeric($balance)) {
            return [
                'successful' => false,
                'balance' => null,
                'currency' => null,
                'message' => 'Provider returned an invalid balance value.',
            ];
        }

        $currency = $this->readPath(
            $result['body'],
            $paths['currency_path'] ?? null
        );

        $currency = is_scalar($currency)
            ? trim((string) $currency)
            : null;

        if ($currency === '' || ($currency !== null && strlen($currency) > 10)) {
            $currency = null;
        }

        return [
            'successful' => true,
            'balance' => $balance,
            'currency' => $currency,
            'message' => null,
        ];
    }

    public function classifyStatus(array $response): string
    {
        if (($response['verified'] ?? false) !== true) {
            return 'unknown';
        }

        $status = strtolower(trim((string) ($response['provider_status'] ?? '')));

        if ($status === '') {
            return 'unknown';
        }

        $statuses = $this->api['statuses'] ?? [];

        if (in_array($status, $this->normalizeStatuses($statuses['successful'] ?? []), true)) {
            return 'delivered';
        }

        if (in_array($status, $this->normalizeStatuses($statuses['failed'] ?? []), true)) {
            return 'failed';
        }

        return 'unknown';
    }

    private function endpoint(string $name): array
    {
        $endpoint = $this->api['endpoints'][$name] ?? null;

        if (! is_array($endpoint) || blank($endpoint['path'] ?? null)) {
            throw new RuntimeException("The {$name} API endpoint is not configured for this provider.");
        }

        $method = strtoupper((string) ($endpoint['method'] ?? 'GET'));

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new RuntimeException("Unsupported HTTP method for the {$name} endpoint.");
        }

        $endpoint['method'] = $method;

        return $endpoint;
    }

    /**
     * Validate and pin a provider API destination to a public IP.
     *
     * This prevents private-network destinations and DNS rebinding between
     * validation and connection. Redirects are disabled on the HTTP request.
     */
    private function resolvePublicApiDestination(string $baseUrl): array
    {
        if (! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Provider API base URL must be a valid HTTPS URL.');
        }

        $parts = parse_url($baseUrl);

        if (
            ! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || blank($parts['host'] ?? null)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('Provider API base URL must be a valid HTTPS URL without credentials, query parameters or fragments.');
        }

        $host = strtolower((string) $parts['host']);
        $port = (int) ($parts['port'] ?? 443);

        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('Provider API URL contains an invalid port.');
        }

        $publicIpFlags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        $literalIp = filter_var($host, FILTER_VALIDATE_IP);

        if ($literalIp !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, $publicIpFlags) === false) {
                throw new RuntimeException('Provider API destination must use a public IP address.');
            }

            return ['curl_options' => []];
        }

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new RuntimeException('Provider API URL contains an invalid hostname.');
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (! is_array($records) || $records === []) {
            throw new RuntimeException('Provider API hostname could not be resolved safely.');
        }

        $addresses = [];

        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (! is_string($address) || $address === '') {
                continue;
            }

            if (filter_var($address, FILTER_VALIDATE_IP, $publicIpFlags) === false) {
                throw new RuntimeException('Provider API hostname resolves to a private or reserved IP address.');
            }

            $addresses[] = $address;
        }

        if ($addresses === []) {
            throw new RuntimeException('Provider API hostname has no usable public IP address.');
        }

        $selectedIp = $addresses[0];
        $curlIp = str_contains($selectedIp, ':')
            ? '[' . $selectedIp . ']'
            : $selectedIp;

        return [
            'curl_options' => [
                CURLOPT_RESOLVE => [
                    $host . ':' . $port . ':' . $curlIp,
                ],
            ],
        ];
    }

    private function send(array $endpoint, array $variables, array $networkConfiguration = []): array
    {
        $baseUrl = rtrim((string) $this->provider->api_base_url, '/');
        $destination = $this->resolvePublicApiDestination($baseUrl);

        $pathTemplate = (string) $endpoint['path'];
        $this->assertSafeEndpointPath($pathTemplate);
        $path = $this->replacePathVariables($pathTemplate, $variables);
        $url = $baseUrl . '/' . ltrim($path, '/');

        $baseParts = parse_url($baseUrl);
        $urlParts = parse_url($url);

        if (
            ! is_array($baseParts) || ! is_array($urlParts)
            || strtolower((string) ($baseParts['scheme'] ?? '')) !== strtolower((string) ($urlParts['scheme'] ?? ''))
            || strtolower((string) ($baseParts['host'] ?? '')) !== strtolower((string) ($urlParts['host'] ?? ''))
            || (int) ($baseParts['port'] ?? 443) !== (int) ($urlParts['port'] ?? 443)
            || isset($urlParts['user']) || isset($urlParts['pass'])
        ) {
            throw new RuntimeException('Provider endpoint resolved outside the configured API destination.');
        }

        $timeout = max(5, min(120, (int) $this->provider->timeout_seconds));
        $request = Http::acceptJson()
            ->connectTimeout(min(15, $timeout))
            ->timeout($timeout)
            ->withOptions([
                'verify' => true,
                'allow_redirects' => false,
                'curl' => $destination['curl_options'],
            ]);

        $auth = $this->api['auth'] ?? [];
        $authType = strtolower((string) ($auth['type'] ?? 'bearer'));

        if ($authType === 'bearer') {
            $request = $request->withToken((string) $this->provider->api_key);
        } elseif ($authType === 'token') {
            $header = (string) ($auth['header'] ?? 'Authorization');
            $prefix = (string) ($auth['prefix'] ?? 'Token ');
            $authHeaders = [$header => $prefix . (string) $this->provider->api_key];
            $this->assertSafeHeaders($authHeaders);
            $request = $request->withHeaders($authHeaders);
        } elseif ($authType === 'api_key') {
            $header = (string) ($auth['header'] ?? 'X-API-Key');
            $authHeaders = [$header => (string) $this->provider->api_key];
            $this->assertSafeHeaders($authHeaders);
            $request = $request->withHeaders($authHeaders);
        } elseif ($authType === 'basic') {
            $request = $request->withBasicAuth(
                (string) $this->provider->api_key,
                (string) $this->provider->api_secret
            );
        } elseif ($authType !== 'none') {
            throw new RuntimeException('Unsupported provider authentication type.');
        }

        $headers = $this->replaceVariables(
            $endpoint['headers'] ?? [],
            array_merge($variables, [
                'api_key' => (string) $this->provider->api_key,
                'api_secret' => (string) $this->provider->api_secret,
            ])
        );

        if (is_array($headers) && $headers !== []) {
            $this->assertSafeHeaders($headers);
            $request = $request->withHeaders($headers);
        }

        $query = $this->replaceVariables($endpoint['query'] ?? [], $variables);
        $body = $this->replaceVariables($endpoint['body'] ?? [], $variables);

        $method = $endpoint['method'];
        $bodyFormat = strtolower(trim((string) ($endpoint['body_format'] ?? 'json')));

        if (! in_array($bodyFormat, ['json', 'form'], true)) {
            throw new RuntimeException(
                'Unsupported provider request body format. Use json or form.'
            );
        }

        // Keep JSON as the backward-compatible default. Providers that require
        // application/x-www-form-urlencoded can select form per endpoint.
        $request = $bodyFormat === 'form'
            ? $request->asForm()
            : $request->asJson();

        $bodyOption = $bodyFormat === 'form' ? 'form_params' : 'json';

        $response = $method === 'GET'
            ? $request->get($url, is_array($query) ? $query : [])
            : $request->send($method, $url, [
                'query' => is_array($query) ? $query : [],
                $bodyOption => is_array($body) ? $body : [],
            ]);

        return [
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'body' => $response->json() ?? $response->body(),
        ];
    }

    private function assertSafeEndpointPath(string $path): void
    {
        $path = trim($path);

        if (
            $path === ''
            || str_starts_with($path, '//')
            || preg_match('/^[a-z][a-z0-9+.-]*:/i', $path)
            || preg_match('~[?#\\\\\x00-\x1F\x7F]~', $path)
        ) {
            throw new RuntimeException('Provider endpoint path must be a safe relative URL path without query parameters or fragments.');
        }

        foreach (explode('/', ltrim($path, '/')) as $segment) {
            $decoded = $segment;

            for ($i = 0; $i < 3; $i++) {
                $next = rawurldecode($decoded);

                if ($next === $decoded) {
                    break;
                }

                $decoded = $next;
            }

            if (
                $decoded === '.' || $decoded === '..'
                || str_contains($decoded, '/') || str_contains($decoded, '\\')
                || preg_match('~[\x00-\x1F\x7F?#]~', $decoded)
            ) {
                throw new RuntimeException('Provider endpoint path contains an unsafe path segment.');
            }
        }
    }

    private function replacePathVariables(string $path, array $variables): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/',
            function (array $matches) use ($variables): string {
                $key = $matches[1];

                if (! array_key_exists($key, $variables) || ! is_scalar($variables[$key])) {
                    return '';
                }

                return rawurlencode((string) $variables[$key]);
            },
            $path
        ) ?? throw new RuntimeException('Unable to resolve provider endpoint path variables.');
    }

    private function assertSafeHeaders(array $headers): void
    {
        $blocked = [
            'host', 'content-length', 'transfer-encoding',
            'connection', 'proxy-authorization', 'proxy-connection',
        ];

        foreach ($headers as $name => $value) {
            $name = (string) $name;
            $lower = strtolower($name);

            if (
                ! preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $name)
                || in_array($lower, $blocked, true)
                || str_starts_with($lower, 'proxy-')
                || ! is_scalar($value)
            ) {
                throw new RuntimeException('Provider request contains an invalid or restricted HTTP header.');
            }

            if (preg_match('/[\r\n\x00]/', (string) $value)) {
                throw new RuntimeException('Provider request header values cannot contain line breaks or null bytes.');
            }
        }
    }

    private function networkConfiguration(string $network): array
    {
        $allowed = ['MTN', 'Airtel', 'Glo', '9mobile'];

        if (! in_array($network, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported Airtime Swap network.');
        }

        $configuration = $this->provider->networks()
            ->where('network', $network)
            ->where('is_enabled', true)
            ->first();

        if (! $configuration) {
            throw new RuntimeException("Provider network configuration is missing for {$network}.");
        }

        return is_array($configuration->configuration)
            ? $configuration->configuration
            : [];
    }

    private function replaceVariables(mixed $value, array $variables): mixed
    {
        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = $this->replaceVariables($item, $variables);
            }

            return $result;
        }

        if (! is_string($value)) {
            return $value;
        }

        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/',
            function (array $matches) use ($variables) {
                $key = $matches[1];

                return array_key_exists($key, $variables)
                    && is_scalar($variables[$key])
                    ? (string) $variables[$key]
                    : '';
            },
            $value
        );
    }

    private function sanitizeProviderResponse(mixed $value): mixed
    {
        $secrets = array_filter([
            (string) $this->provider->api_key,
            (string) $this->provider->api_secret,
        ], static fn (string $secret): bool => $secret !== '');

        if (is_string($value)) {
            return $secrets === []
                ? $value
                : str_replace($secrets, '[REDACTED]', $value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $sanitized = [];

        foreach ($value as $key => $item) {
            $normalizedKey = strtolower(
                str_replace([' ', '-', '.'], '_', (string) $key)
            );

            if (
                str_contains($normalizedKey, 'authorization')
                || str_contains($normalizedKey, 'cookie')
                || str_contains($normalizedKey, 'password')
                || str_contains($normalizedKey, 'secret')
                || str_contains($normalizedKey, 'token')
                || str_contains($normalizedKey, 'credential')
                || str_contains($normalizedKey, 'api_key')
            ) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            $sanitized[$key] = $this->sanitizeProviderResponse($item);
        }

        return $sanitized;
    }

    private function readPath(mixed $data, mixed $path): mixed
    {
        if (! is_array($data) || ! is_string($path) || trim($path) === '') {
            return null;
        }

        return data_get($data, $path);
    }

    private function normalizeStatuses(mixed $statuses): array
    {
        if (is_string($statuses)) {
            $statuses = explode(',', $statuses);
        }

        if (! is_array($statuses)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($status) => strtolower(trim((string) $status)),
            $statuses
        )));
    }
}
