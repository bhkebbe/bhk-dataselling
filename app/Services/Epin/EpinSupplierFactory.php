<?php

namespace App\Services\Epin;

use App\Models\ApiProvider;
use App\Services\Epin\Contracts\EpinSupplierInterface;
use App\Services\Epin\Providers\AccessVtuEpinAdapter;
use App\Services\Epin\Providers\VtpassEpinAdapter;
use RuntimeException;

final class EpinSupplierFactory
{
    /**
     * Build an approved E-PIN supplier adapter.
     *
     * This method performs configuration checks only.
     * It does not make an HTTP request.
     */
    public function make(
        ApiProvider $provider,
        bool $forReconciliation = false
    ): EpinSupplierInterface {
        if (!$provider->exists || !$provider->getKey()) {
            throw new RuntimeException(
                'A persisted API provider is required.'
            );
        }

        if (!$provider->isConfigured()) {
            throw new RuntimeException(
                'The selected E-PIN supplier is not configured.'
            );
        }

        if (!$forReconciliation) {
            if (!$provider->is_enabled) {
                throw new RuntimeException(
                    'The selected E-PIN supplier is disabled.'
                );
            }

            if ($provider->health_status === 'unavailable') {
                throw new RuntimeException(
                    'The selected E-PIN supplier is marked unavailable.'
                );
            }

            $epinServiceEnabled = $provider->services()
                ->where('service_code', 'epin')
                ->where('is_enabled', true)
                ->exists();

            if (!$epinServiceEnabled) {
                throw new RuntimeException(
                    'E-PIN service is not enabled for this supplier.'
                );
            }
        }

        return match (strtolower(trim((string) $provider->code))) {
            'accessvtu' => new AccessVtuEpinAdapter($provider),

            'vtpass' => new VtpassEpinAdapter($provider),

            default => throw new RuntimeException(
                'No E-PIN supplier adapter is registered for this provider.'
            ),
        };
    }
}
