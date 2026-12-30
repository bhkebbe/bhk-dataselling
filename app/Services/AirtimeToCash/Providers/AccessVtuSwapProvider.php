<?php

namespace App\Services\AirtimeToCash\Providers;

use App\Models\AirtimeToCashProvider;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class AccessVtuSwapProvider implements AirtimeToCashProviderInterface
{
    public function __construct(
        private readonly AirtimeToCashProvider $provider
    ) {}

    public function code(): string
    {
        return 'accessvtu';
    }

    public function getNetworkDetails(string $network): array
    {
        $configuration = $this->networkConfiguration($network);
        $networkId = $configuration['airtime_swap_network_id'] ?? null;

        if (! is_numeric($networkId) || (int) $networkId < 1) {
            throw new RuntimeException(
                "The AccessVTU Airtime Swap network ID for {$network} has not been configured."
            );
        }

        $response = $this->request()
            ->get($this->baseUrl() . '/airtime-swap/details', [
                'network' => (int) $networkId,
            ]);

        return [
            'provider' => $this->code(),
            'network' => $network,
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'verified' => false,
            'details' => $this->sanitizeProviderResponse($response->json()),
            'response' => $this->sanitizeProviderResponse($response->json() ?? $response->body()),
        ];
    }

    public function submitSwap(array $details): array
    {
        throw new RuntimeException(
            'AccessVTU Airtime Swap submission is disabled until its exact request fields and verification rules are confirmed.'
        );
    }

    public function checkSwapStatus(string $providerReference): array
    {
        $providerReference = trim($providerReference);

        if ($providerReference === '') {
            throw new InvalidArgumentException(
                'A provider transaction reference is required.'
            );
        }

        $response = $this->request()
            ->get(
                $this->baseUrl() . '/transaction/' . rawurlencode($providerReference)
            );

        $body = $response->json();

        $providerStatus = is_array($body)
            ? ($body['Status'] ?? data_get($body, 'data.Status'))
            : null;

        $providerStatus = $this->sanitizeProviderResponse($providerStatus);

        return [
            'provider' => $this->code(),
            'provider_reference' => $providerReference,
            'provider_status' => is_scalar($providerStatus)
                ? $providerStatus
                : null,
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'verified' => false,
            'message' => 'Provider response received; final Airtime Swap status rules are not yet verified.',
            'response' => $this->sanitizeProviderResponse($body ?? $response->body()),
        ];
    }

    public function classifyStatus(array $response): string
    {
        // Do not infer final transaction outcomes from undocumented
        // response fields or ordinary Airtime transaction statuses.
        return 'unknown';
    }

    private function networkConfiguration(string $network): array
    {
        $allowed = ['MTN', 'Airtel', 'Glo', '9mobile'];

        if (! in_array($network, $allowed, true)) {
            throw new InvalidArgumentException(
                'Unsupported Airtime Swap network.'
            );
        }

        $configuration = $this->provider->networks()
            ->where('network', $network)
            ->where('is_enabled', true)
            ->first();

        if (! $configuration) {
            throw new RuntimeException(
                "AccessVTU Airtime Swap is not configured for {$network}."
            );
        }

        return $configuration->configuration ?? [];
    }

    private function sanitizeProviderResponse(mixed $value): mixed
    {
        $secrets = array_filter([
            trim((string) $this->provider->api_key),
            trim((string) $this->provider->api_secret),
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

    private function request()
    {
        $this->ensureConfigured();

        $destination = $this->resolvePublicApiDestination($this->baseUrl());

        return Http::acceptJson()
            ->withHeaders([
                'Authorization' => 'Token ' . trim($this->provider->api_key),
            ])
            ->connectTimeout(10)
            ->timeout(30)
            ->withOptions([
                'verify' => true,
                'allow_redirects' => false,
                'curl' => $destination['curl_options'],
            ]);
    }

    /**
     * Reject private/reserved destinations and pin DNS to a validated IP.
     */
    private function resolvePublicApiDestination(string $baseUrl): array
    {
        if (! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('AccessVTU API base URL must be a valid HTTPS URL.');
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
            throw new RuntimeException('AccessVTU API base URL must be HTTPS without credentials, query parameters or fragments.');
        }

        $host = strtolower((string) $parts['host']);
        $port = (int) ($parts['port'] ?? 443);

        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('AccessVTU API URL contains an invalid port.');
        }

        $publicIpFlags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, $publicIpFlags) === false) {
                throw new RuntimeException('AccessVTU API destination must use a public IP address.');
            }

            return ['curl_options' => []];
        }

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new RuntimeException('AccessVTU API URL contains an invalid hostname.');
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (! is_array($records) || $records === []) {
            throw new RuntimeException('AccessVTU API hostname could not be resolved safely.');
        }

        $addresses = [];

        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (! is_string($address) || $address === '') {
                continue;
            }

            if (filter_var($address, FILTER_VALIDATE_IP, $publicIpFlags) === false) {
                throw new RuntimeException('AccessVTU API hostname resolves to a private or reserved IP address.');
            }

            $addresses[] = $address;
        }

        if ($addresses === []) {
            throw new RuntimeException('AccessVTU API hostname has no usable public IP address.');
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

    private function ensureConfigured(): void
    {
        if (
            ! filter_var($this->provider->api_base_url, FILTER_VALIDATE_URL) ||
            strtolower((string) parse_url($this->provider->api_base_url, PHP_URL_SCHEME)) !== 'https' ||
            blank($this->provider->api_key)
        ) {
            throw new RuntimeException(
                'AccessVTU Airtime Swap provider credentials or HTTPS base URL are missing.'
            );
        }
    }

    private function baseUrl(): string
    {
        return rtrim($this->provider->api_base_url, '/');
    }
}
