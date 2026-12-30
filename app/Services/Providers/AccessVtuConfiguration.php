<?php

namespace App\Services\Providers;

use App\Models\ApiProvider;
use RuntimeException;

class AccessVtuConfiguration
{
    public function provider(): ?ApiProvider
    {
        return ApiProvider::query()
            ->where('code', 'accessvtu')
            ->first();
    }

    public function isConfigured(): bool
    {
        $provider = $this->provider();

        if (!$provider || !$provider->isConfigured()) {
            return false;
        }

        $url = trim((string) $provider->api_base_url);
        $key = trim((string) ($provider->credentials['api_key'] ?? ''));

        return $key !== ''
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';
    }

    public function isEnabled(): bool
    {
        return $this->provider()?->is_enabled === true;
    }

    public function baseUrl(): string
    {
        $provider = $this->provider();

        if (!$provider) {
            throw new RuntimeException('AccessVTU provider is not registered in the Admin Portal.');
        }

        $url = rtrim(trim((string) $provider->api_base_url), '/');

        if (
            filter_var($url, FILTER_VALIDATE_URL) === false
            || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
        ) {
            throw new RuntimeException('AccessVTU HTTPS configuration is invalid.');
        }

        return $url;
    }

    public function apiKey(): string
    {
        $provider = $this->provider();
        $key = trim((string) ($provider?->credentials['api_key'] ?? ''));

        if ($key === '') {
            throw new RuntimeException('AccessVTU API credentials are not configured in the Admin Portal.');
        }

        return $key;
    }

    public function assertAvailable(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('AccessVTU is not correctly configured in the Admin Portal.');
        }

        if (!$this->isEnabled()) {
            throw new RuntimeException('AccessVTU is currently disabled in the Admin Portal.');
        }
    }
}
