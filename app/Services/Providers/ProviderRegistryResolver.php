<?php

namespace App\Services\Providers;

use App\Models\ApiProviderService;
use Illuminate\Support\Collection;

/**
 * Read-only resolver for the central provider registry.
 *
 * This service deliberately does not submit purchases, change provider flags,
 * update balances, or write transaction records. It is used during the
 * shadow-routing rollout while the existing live router remains authoritative.
 */
class ProviderRegistryResolver
{
    /**
     * Return matching registry assignments, including disabled/ineligible
     * records so administrators can see exactly why a provider was skipped.
     */
    public function inspect(string $serviceCode, ?string $networkCode = null): Collection
    {
        $serviceCode = strtolower(trim($serviceCode));
        $networkCode = $this->normalizeNetwork($networkCode);

        $assignments = ApiProviderService::query()
            ->with('provider')
            ->where('service_code', $serviceCode)
            ->orderBy('priority')
            ->orderBy('id')
            ->get()
            ->filter(function (ApiProviderService $assignment) use ($networkCode): bool {
                $assignedNetwork = $this->normalizeNetwork($assignment->network_code);

                return $networkCode === null
                    || $assignedNetwork === null
                    || $assignedNetwork === $networkCode;
            })
            ->values();

        // With a requested network, a network-specific primary takes precedence
        // over the wildcard primary. Without one, report each scope's own primary.
        $selectedPrimaryIds = collect();

        if ($networkCode === null) {
            $selectedPrimaryIds = $assignments
                ->filter(fn (ApiProviderService $assignment): bool => $assignment->is_primary)
                ->map(fn (ApiProviderService $assignment) => $assignment->getKey())
                ->values();
        } else {
            $primaryAssignment = $assignments->first(
                fn (ApiProviderService $assignment): bool =>
                    $assignment->is_primary
                    && $this->normalizeNetwork($assignment->network_code) === $networkCode
            );

            if ($primaryAssignment === null) {
                $primaryAssignment = $assignments->first(
                    fn (ApiProviderService $assignment): bool =>
                        $assignment->is_primary
                        && $this->normalizeNetwork($assignment->network_code) === null
                );
            }

            if ($primaryAssignment !== null) {
                $selectedPrimaryIds->push($primaryAssignment->getKey());
            }
        }

        return $assignments
            ->map(function (ApiProviderService $assignment) use ($selectedPrimaryIds): array {
                $provider = $assignment->provider;
                $reasons = [];

                $healthFresh = $provider !== null
                    && $provider->last_health_check_at !== null
                    && $provider->last_health_check_at->gte(now()->subMinutes(20));

                $healthHealthy = $provider !== null
                    && $provider->health_status === 'healthy';

                $failuresClear = $provider !== null
                    && (int) $provider->consecutive_failures === 0;

                $configured = $provider !== null
                    && $provider->isConfigured();

                if ($provider === null) {
                    $reasons[] = 'provider record missing';
                } else {
                    if (!$provider->is_enabled) {
                        $reasons[] = 'provider disabled in registry';
                    }

                    if (!$configured) {
                        $reasons[] = 'provider URL or credentials incomplete';
                    }

                    if (!$healthHealthy) {
                        $reasons[] = 'provider health is not healthy';
                    }

                    if (!$healthFresh) {
                        $reasons[] = 'provider health check missing or older than 20 minutes';
                    }

                    if (!$failuresClear) {
                        $reasons[] = 'provider has consecutive health-check failures';
                    }
                }

                if (!$assignment->is_enabled) {
                    $reasons[] = 'service assignment disabled';
                }

                $registryEligible = $provider !== null
                    && $provider->is_enabled
                    && $configured
                    && $healthHealthy
                    && $healthFresh
                    && $failuresClear
                    && $assignment->is_enabled;

                return [
                    'provider_id' => $provider?->id,
                    'provider' => $provider?->code ?? 'missing',
                    'service' => $assignment->service_code,
                    'network' => $assignment->network_code === ''
                        ? 'all'
                        : $assignment->network_code,
                    'priority' => $assignment->priority,
                    'provider_enabled' => (bool) ($provider?->is_enabled ?? false),
                    'service_enabled' => (bool) $assignment->is_enabled,
                    'configured' => (bool) $configured,
                    'health' => $provider?->health_status ?? 'missing',
                    'health_check_fresh' => $healthFresh,
                    'consecutive_failures' => (int) ($provider?->consecutive_failures ?? 0),
                    'balance_status' => $provider?->balance_status ?? 'unknown',
                    'balance_verified' => $provider?->last_balance_check_at !== null,
                    'is_primary' => (bool) $assignment->is_primary,
                    'primary_scope' => $assignment->primary_scope,
                    'primary_selected' => $selectedPrimaryIds->contains($assignment->getKey()),
                    'registry_eligible' => $registryEligible,
                    'primary_eligible' => $selectedPrimaryIds->contains($assignment->getKey())
                        && $registryEligible,
                    'reasons' => $reasons,
                ];
            })
            ->values();
    }

    private function normalizeNetwork(?string $network): ?string
    {
        $network = strtolower(trim((string) $network));

        if ($network === '') {
            return null;
        }

        return match ($network) {
            'mtn' => 'mtn',
            'airtel' => 'airtel',
            'glo' => 'glo',
            '9mobile', 'etisalat' => '9mobile',
            default => $network,
        };
    }
}
