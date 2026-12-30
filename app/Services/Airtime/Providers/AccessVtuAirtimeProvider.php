<?php

namespace App\Services\Airtime\Providers;

use App\Services\Airtime\Contracts\AirtimeProviderInterface;
use App\Services\Providers\AccessVtuConfiguration;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class AccessVtuAirtimeProvider implements AirtimeProviderInterface
{
    private const NETWORKS = [
        'mtn' => 1,
        'airtel' => 2,
        'glo' => 3,
        '9mobile' => 4,
        'etisalat' => 4,
    ];

    public function name(): string
    {
        return 'accessvtu';
    }

    public function isConfigured(): bool
    {
        $configuration = app(AccessVtuConfiguration::class);

        return $configuration->isConfigured()
            && $configuration->isEnabled();
    }

    public function purchase(
        string $network,
        float $amount,
        string $phone,
        string $reference
    ): array {
        $networkId = self::NETWORKS[strtolower(trim($network))] ?? null;

        if ($networkId === null) {
            throw new InvalidArgumentException(
                'Unsupported AccessVtu airtime network.'
            );
        }

        if (!is_finite($amount) || $amount <= 0) {
            throw new InvalidArgumentException(
                'A valid airtime amount is required.'
            );
        }

        $this->validateInputs($phone, $reference);
        $this->ensureConfigured();

        $response = Http::acceptJson()
            ->asJson()
            ->withHeaders($this->headers())
            ->connectTimeout(10)
            ->timeout(45)
            ->post($this->baseUrl() . '/airtime', [
                'network' => $networkId,
                'phone' => trim($phone),
                'amount' => number_format($amount, 2, '.', ''),
                'type' => 'VTU',
                'request-id' => $reference,
            ]);

        return $this->formatResult($response->status(), $response->json(), $reference);
    }

    public function checkStatus(string $providerReference): array
    {
        $providerReference = trim($providerReference);

        if ($providerReference === '') {
            throw new InvalidArgumentException(
                'A provider transaction reference is required.'
            );
        }

        $this->ensureConfigured();

        $response = Http::acceptJson()
            ->withHeaders($this->headers())
            ->connectTimeout(10)
            ->timeout(30)
            ->get(
                $this->baseUrl() . '/transaction/' . rawurlencode($providerReference)
            );

        return $this->formatResult(
            $response->status(),
            $response->json(),
            $providerReference
        );
    }

    private function classify(
        array $body,
        int $httpStatus,
        bool $referenceVerified
    ): string {
        // HTTP success and an exact transaction-reference match are both
        // required before interpreting the provider transaction status.
        if (
            $httpStatus < 200
            || $httpStatus >= 300
            || !$referenceVerified
        ) {
            return 'unknown';
        }

        $status = strtolower(trim((string) (
            $body['Status']
            ?? data_get($body, 'data.Status')
            ?? data_get($body, 'transaction.Status')
            ?? ''
        )));

        if (in_array($status, [
            'delivered', 'successful', 'success', 'completed',
        ], true)) {
            return 'delivered';
        }

        if (in_array($status, [
            'failed', 'failure', 'rejected',
        ], true)) {
            return 'failed';
        }

        if (in_array($status, [
            'pending', 'processing', 'initiated', 'in_progress',
        ], true)) {
            return 'pending';
        }

        return 'unknown';
    }

    private function formatResult(
        int $httpStatus,
        mixed $body,
        string $reference
    ): array {
        $body = is_array($body) ? $body : [];

        $returnedProviderReference = null;

        foreach ([
            data_get($body, 'request-id'),
            data_get($body, 'reference'),
            data_get($body, 'data.request-id'),
            data_get($body, 'data.reference'),
            data_get($body, 'transaction.request-id'),
            data_get($body, 'transaction.reference'),
        ] as $candidate) {
            if (!is_string($candidate) && !is_numeric($candidate)) {
                continue;
            }

            $candidate = trim((string) $candidate);

            if (
                $candidate !== ''
                && !in_array(strtolower($candidate), [
                    'not generated',
                    'not_generated',
                    'n/a',
                    'na',
                    'null',
                    'none',
                    'undefined',
                    '-',
                ], true)
            ) {
                $returnedProviderReference = $candidate;
                break;
            }
        }

        $referenceVerified = $httpStatus >= 200
            && $httpStatus < 300
            && is_string($returnedProviderReference)
            && $reference !== ''
            && hash_equals($reference, $returnedProviderReference);

        return [
            'provider' => $this->name(),
            'provider_reference' => $returnedProviderReference ?? $reference,
            'returned_provider_reference' => $returnedProviderReference,
            'reference_verified' => $referenceVerified,
            'status' => $this->classify(
                $body,
                $httpStatus,
                $referenceVerified
            ),
            'raw' => [
                'http_status' => $httpStatus,
                'http_successful' => $httpStatus >= 200 && $httpStatus < 300,
                'body' => $body,
            ],
        ];
    }

    private function validateInputs(string $phone, string $reference): void
    {
        if (!preg_match('/^0[7-9][0-1][0-9]{8}$/', trim($phone))) {
            throw new InvalidArgumentException(
                'A valid Nigerian phone number is required.'
            );
        }

        if (
            trim($reference) === ''
            || strlen($reference) > 36
        ) {
            throw new InvalidArgumentException(
                'AccessVtu requires a transaction reference of up to 36 characters.'
            );
        }
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException(
                'AccessVtu is not configured correctly.'
            );
        }
    }

    private function baseUrl(): string
    {
        return app(AccessVtuConfiguration::class)->baseUrl();
    }

    private function headers(): array
    {
        return [
            'Authorization' => 'Token ' . app(AccessVtuConfiguration::class)->apiKey(),
            'Content-Type' => 'application/json',
        ];
    }
}
