<?php

namespace App\Services\Providers;

use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class AccessVtuDataCatalogue
{
    /**
     * Read one variation from the live catalogue.
     * This method never synchronises or modifies local plan records.
     */
    public function findVariation(int $variationId): array
    {
        if ($variationId <= 0) {
            throw new RuntimeException('The AccessVTU variation ID is invalid.');
        }

        $configuration = app(AccessVtuConfiguration::class);
        $configuration->assertAvailable();

        $baseUrl = $configuration->baseUrl();
        $apiKey = $configuration->apiKey();

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => 'Token ' . $apiKey])
                ->connectTimeout(10)
                ->timeout(25)
                ->get($baseUrl . '/data_plans');
        } catch (Throwable $exception) {
            report($exception);
            throw new RuntimeException('Unable to reach the AccessVTU catalogue. No product changes were made.');
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'AccessVTU returned HTTP ' . $response->status() . '. No product changes were made.'
            );
        }

        $payload = $response->json();

        if (is_array($payload) && array_is_list($payload)) {
            $items = $payload;
        } elseif (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
            $items = $payload['data'];
        } else {
            throw new RuntimeException('AccessVTU returned an unsupported catalogue response.');
        }

        if (!array_is_list($items) || $items === []) {
            throw new RuntimeException('AccessVTU returned an empty or invalid catalogue.');
        }

        $matches = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $rawId = $item['plan_id'] ?? null;

            if (
                !is_numeric($rawId)
                || (int) $rawId <= 0
                || (string) (int) $rawId !== (string) $rawId
            ) {
                continue;
            }

            if ((int) $rawId !== $variationId) {
                continue;
            }

            $networkInput = trim((string) ($item['network'] ?? ''));
            $networkKey = preg_replace('/[^a-z0-9]/', '', strtolower($networkInput));

            $network = match ($networkKey) {
                'mtn' => 'MTN',
                'airtel' => 'Airtel',
                'glo' => 'Glo',
                '9mobile', 'etisalat' => '9mobile',
                default => null,
            };

            $price = $item['price'] ?? null;
            $priceString = is_string($price) || is_int($price) || is_float($price)
                ? trim((string) $price)
                : '';

            if (
                $network === null
                || !preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $priceString)
                || !preg_match('/[1-9]/', $priceString)
            ) {
                throw new RuntimeException(
                    'The selected variation has invalid network or provider-price data.'
                );
            }

            [$whole, $fraction] = array_pad(explode('.', $priceString, 2), 2, '');
            $whole = ltrim($whole, '0');
            $whole = $whole === '' ? '0' : $whole;
            $providerPrice = $whole . '.' . str_pad($fraction, 2, '0');

            $providerDay = trim((string) ($item['day'] ?? ''));
            $validity = '';

            if ($providerDay !== '') {
                $validity = $providerDay;

                if (preg_match('/^\d+$/D', $providerDay)) {
                    $days = (int) $providerDay;
                    $validity = $days . ($days === 1 ? ' Day' : ' Days');
                }
            } else {
                $durationSource = trim(
                    (string) ($item['name'] ?? '') . ' ' .
                    (string) ($item['type'] ?? '')
                );

                if (preg_match('/(?:^|\s[-–]\s*)(\d{1,3})\s*$/u', $durationSource, $match)) {
                    $days = (int) $match[1];

                    if ($days > 0) {
                        $validity = $days . ($days === 1 ? ' Day' : ' Days');
                    }
                }
            }

            if ($validity === '') {
                throw new RuntimeException(
                    'The selected variation has no verifiable validity period.'
                );
            }

            $nameParts = [];
            $seenParts = [];

            foreach ([
                trim((string) ($item['name'] ?? '')),
                trim((string) ($item['datasize'] ?? '')),
                trim((string) ($item['type'] ?? '')),
                $providerDay,
            ] as $part) {
                if ($part === '') {
                    continue;
                }

                $key = strtolower($part);

                if (!isset($seenParts[$key])) {
                    $seenParts[$key] = true;
                    $nameParts[] = $part;
                }
            }

            $matches[] = [
                'variation_id' => $variationId,
                'network' => $network,
                'datasize' => trim((string) ($item['datasize'] ?? '')),
                'plan_name' => substr(implode(' - ', $nameParts), 0, 255),
                'validity' => $validity,
                'provider_price' => $providerPrice,
            ];
        }

        if (count($matches) !== 1) {
            throw new RuntimeException(
                count($matches) === 0
                    ? 'The variation ID was not found in the current AccessVTU catalogue.'
                    : 'The variation ID appears more than once in the catalogue. Mapping was rejected.'
            );
        }

        return $matches[0];
    }

    /**
     * Verify the variation against the local product plan and configured cost.
     */
    public function assertProductMapping(
        int $variationId,
        string $expectedNetwork,
        string $expectedPlanName,
        string $expectedValidity,
        string $configuredProviderCost
    ): array {
        $variation = $this->findVariation($variationId);

        if (strcasecmp(trim($variation['network']), trim($expectedNetwork)) !== 0) {
            throw new RuntimeException('The selected variation belongs to a different network.');
        }

        $normalise = static fn (string $value): string =>
            strtolower((string) preg_replace('/[^a-z0-9]/i', '', $value));

        $catalogueSize = $normalise((string) $variation['datasize']);
        $productSize = $normalise($expectedPlanName);

        if (
            $catalogueSize === ''
            || $productSize === ''
            || $catalogueSize !== $productSize
        ) {
            throw new RuntimeException('The selected variation does not match the product data size.');
        }

        if (
            $normalise((string) $variation['validity'])
            !== $normalise($expectedValidity)
        ) {
            throw new RuntimeException('The selected variation does not match the product validity period.');
        }

        if (
            !preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $configuredProviderCost)
            || !preg_match('/[1-9]/', $configuredProviderCost)
        ) {
            throw new RuntimeException('The configured provider cost must be greater than zero.');
        }

        if (
            BigDecimal::of($configuredProviderCost)
                ->compareTo(BigDecimal::of($variation['provider_price'])) !== 0
        ) {
            throw new RuntimeException(
                'The configured provider cost differs from the current AccessVTU catalogue price. Review the price before saving.'
            );
        }

        return $variation;
    }
}
