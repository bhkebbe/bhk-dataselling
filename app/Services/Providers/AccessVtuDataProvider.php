<?php

namespace App\Services\Providers;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class AccessVtuDataProvider implements ProviderInterface
{
    public function name(): string
    {
        return 'accessvtu';
    }

    public function isAvailable(): bool
    {
        $configuration = app(AccessVtuConfiguration::class);

        return $configuration->isConfigured()
            && $configuration->isEnabled();
    }

    /**
     * Retrieve and validate the current AccessVTU wallet balance.
     *
     * A failed or ambiguous response must never be treated as zero balance.
     */
    public function checkWalletBalance(): array
    {
        if (!$this->isAvailable()) {
            return [
                'verified' => false,
                'error' => 'provider_not_configured',
            ];
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'Authorization' => 'Token ' . trim(
                    (string) app(AccessVtuConfiguration::class)->apiKey()
                ),
            ])
            ->connectTimeout(10)
            ->timeout(20)
            ->get(
                rtrim((string) app(AccessVtuConfiguration::class)->baseUrl(), '/') . '/user'
            );

        if (!$response->successful()) {
            return [
                'verified' => false,
                'error' => 'provider_http_error',
                'http_status' => $response->status(),
            ];
        }

        $body = $response->json();

        if (!is_array($body) || strtolower((string) ($body['status'] ?? '')) !== 'success') {
            return [
                'verified' => false,
                'error' => 'invalid_provider_response',
                'http_status' => $response->status(),
            ];
        }

        $wallet = $body['wallet'] ?? null;
        $walletString = is_string($wallet) || is_int($wallet) || is_float($wallet)
            ? trim((string) $wallet)
            : '';

        if (!preg_match('/^\\d{1,13}(?:\\.\\d{1,2})?$/D', $walletString)) {
            return [
                'verified' => false,
                'error' => 'invalid_wallet_balance',
                'http_status' => $response->status(),
            ];
        }

        $balance = BigDecimal::of($walletString)
            ->toScale(2, RoundingMode::UNNECESSARY);

        foreach ([
            $body['balance'] ?? null,
            data_get($body, 'user.wallet'),
        ] as $reportedBalance) {
            if ($reportedBalance === null) {
                continue;
            }

            $reportedString = is_string($reportedBalance)
                || is_int($reportedBalance)
                || is_float($reportedBalance)
                    ? trim((string) $reportedBalance)
                    : '';

            if (!preg_match('/^\\d{1,13}(?:\\.\\d{1,2})?$/D', $reportedString)) {
                return [
                    'verified' => false,
                    'error' => 'conflicting_provider_balances',
                    'http_status' => $response->status(),
                ];
            }

            $reported = BigDecimal::of($reportedString)
                ->toScale(2, RoundingMode::UNNECESSARY);

            if (
                $reported->minus($balance)->abs()
                    ->compareTo(BigDecimal::of('0.01')) > 0
            ) {
                return [
                    'verified' => false,
                    'error' => 'conflicting_provider_balances',
                    'http_status' => $response->status(),
                ];
            }
        }

        $cashbackInput = data_get($body, 'user.cashback');
        $cashbackString = is_string($cashbackInput)
            || is_int($cashbackInput)
            || is_float($cashbackInput)
                ? trim((string) $cashbackInput)
                : '';

        $cashbackVerified = preg_match(
            '/^\d{1,13}(?:\.\d{1,2})?$/D',
            $cashbackString
        ) === 1;

        $cashbackBalance = $cashbackVerified
            ? (string) BigDecimal::of($cashbackString)
                ->toScale(2, RoundingMode::UNNECESSARY)
            : null;

        return [
            'verified' => true,
            'balance' => (string) $balance,
            'cashback_verified' => $cashbackVerified,
            'cashback_balance' => $cashbackBalance,
            'currency' => 'NGN',
            'source' => 'accessvtu_user_api',
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function getDataPlanCost(array $plan): ?float
    {
        if (
            strtolower((string) ($plan['provider'] ?? '')) !== $this->name()
            || !is_numeric($plan['provider_price'] ?? null)
        ) {
            return null;
        }

        $price = (float) $plan['provider_price'];

        return is_finite($price) && $price > 0 ? $price : null;
    }

    public function purchaseData(
        array $plan,
        string $phoneNumber,
        string $reference
    ): array {
        if (strtolower((string) ($plan['provider'] ?? '')) !== $this->name()) {
            throw new InvalidArgumentException(
                'This service only supports AccessVTU data plans.'
            );
        }

        $planId = filter_var(
            $plan['variation_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($planId === false || $planId === null || $planId <= 0) {
            throw new InvalidArgumentException(
                'The AccessVTU data plan ID is invalid.'
            );
        }

        $phoneNumber = trim($phoneNumber);
        $reference = trim($reference);

        if (!preg_match('/^0[7-9][0-1][0-9]{8}$/', $phoneNumber)) {
            throw new InvalidArgumentException(
                'A valid Nigerian phone number is required.'
            );
        }

        if ($reference === '' || strlen($reference) > 255) {
            throw new InvalidArgumentException(
                'A valid transaction reference is required.'
            );
        }

        if (!$this->isAvailable()) {
            throw new RuntimeException(
                'AccessVTU is not configured correctly.'
            );
        }

        $requestPayload = $plan['request_payload'] ?? null;

        if ($requestPayload !== null) {
            if (
                !is_array($requestPayload)
                || count($requestPayload) !== 4
                || !array_key_exists('phone', $requestPayload)
                || !array_key_exists('plan', $requestPayload)
                || !array_key_exists('bypass', $requestPayload)
                || !array_key_exists('request-id', $requestPayload)
                || !is_string($requestPayload['phone'])
                || !is_string($requestPayload['plan'])
                || !is_bool($requestPayload['bypass'])
                || !is_string($requestPayload['request-id'])
                || $requestPayload['phone'] !== $phoneNumber
                || $requestPayload['plan'] !== (string) $planId
                || $requestPayload['bypass'] !== false
                || $requestPayload['request-id'] !== $reference
            ) {
                throw new InvalidArgumentException(
                    'The saved AccessVTU request payload does not match the transaction.'
                );
            }
        } else {
            $requestPayload = [
                'phone' => $phoneNumber,
                'plan' => $planId,
                'bypass' => false,
                'request-id' => $reference,
            ];
        }

        $response = Http::acceptJson()
            ->asJson()
            ->withHeaders([
                'Authorization' => 'Token ' . trim(
                    (string) app(AccessVtuConfiguration::class)->apiKey()
                ),
            ])
            ->connectTimeout(10)
            ->timeout(45)
            ->post(
                rtrim((string) app(AccessVtuConfiguration::class)->baseUrl(), '/') . '/data',
                $requestPayload
            );

        $body = $response->json();
        $body = is_array($body) ? $body : [];

        $providerReference = data_get($body, 'request-id')
            ?? data_get($body, 'reference')
            ?? data_get($body, 'data.request-id')
            ?? data_get($body, 'data.reference')
            ?? $reference;

        return [
            'provider' => $this->name(),
            'provider_reference' => (string) $providerReference,
            'outcome' => 'unknown',
            'provider_status' => (string) (
                data_get($body, 'Status')
                ?? data_get($body, 'status')
                ?? ''
            ),
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'response' => $body,
            'verification_required' => true,
        ];
    }

    /**
     * Independently verify an AccessVTU data transaction.
     * Ambiguous responses never authorize customer refunds.
     */
    public function checkDataTransactionStatus(string $reference): array
    {
        $reference = trim($reference);

        if ($reference === '' || strlen($reference) > 255) {
            throw new InvalidArgumentException('A valid transaction reference is required.');
        }

        if (!$this->isAvailable()) {
            return [
                'provider' => $this->name(),
                'provider_reference' => $reference,
                'outcome' => 'unknown',
                'error' => 'provider_not_configured',
            ];
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'Authorization' => 'Token ' . trim(
                    (string) app(AccessVtuConfiguration::class)->apiKey()
                ),
            ])
            ->connectTimeout(10)
            ->timeout(25)
            ->get(
                rtrim((string) app(AccessVtuConfiguration::class)->baseUrl(), '/')
                . '/transaction/' . rawurlencode($reference)
            );

        $body = $response->json();
        $body = is_array($body) ? $body : [];

        $returnedReference = data_get($body, 'request-id')
            ?? data_get($body, 'data.request-id')
            ?? data_get($body, 'transaction.request-id');

        $actualStatus = strtolower(trim((string) (
            data_get($body, 'Status')
            ?? data_get($body, 'data.Status')
            ?? data_get($body, 'transaction.Status')
            ?? ''
        )));

        $referenceVerified = $response->successful()
            && is_string($returnedReference)
            && trim($returnedReference) !== ''
            && hash_equals($reference, trim($returnedReference));

        $outcome = 'unknown';

        if ($referenceVerified) {
            if ($actualStatus === 'successful') {
                $outcome = 'delivered';
            } elseif (in_array($actualStatus, [
                'pending', 'processing', 'initiated', 'in_progress',
            ], true)) {
                $outcome = 'pending';
            }
        }

        return [
            'provider' => $this->name(),
            'provider_reference' => is_string($returnedReference)
                && trim($returnedReference) !== ''
                    ? trim($returnedReference)
                    : null,
            'outcome' => $outcome,
            'provider_status' => $actualStatus,
            'http_status' => $response->status(),
            'http_successful' => $response->successful(),
            'reference_verified' => $referenceVerified,
            'response' => $body,
            'checked_at' => now()->toIso8601String(),
        ];
    }

}
