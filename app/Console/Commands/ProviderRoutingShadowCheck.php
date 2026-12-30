<?php

namespace App\Console\Commands;

use App\Services\Airtime\AirtimeProviderRouter;
use App\Services\Providers\ProviderRegistryResolver;
use Illuminate\Console\Command;
use Throwable;

class ProviderRoutingShadowCheck extends Command
{
    protected $signature = 'providers:shadow-check
        {service=airtime : Service code, for example airtime or data}
        {network? : Optional network code, for example MTN}
        {--json : Print machine-readable JSON}';

    protected $description = 'Compare central provider registry eligibility with current live provider routing without submitting purchases.';

    public function handle(ProviderRegistryResolver $resolver): int
    {
        $service = strtolower(trim((string) $this->argument('service')));
        $network = $this->argument('network');

        if (!preg_match('/^[a-z0-9_\-]{2,50}$/', $service)) {
            $this->error('Invalid service code.');
            return self::INVALID;
        }

        $registry = $resolver->inspect($service, $network);
        $liveProviders = [];
        $liveRouterError = null;

        if ($service === 'airtime') {
            try {
                $liveProviders = collect(
                    app(AirtimeProviderRouter::class)->availableInPriorityOrder()
                )->map(fn ($provider) => strtolower($provider->name()))->values()->all();
            } catch (Throwable $exception) {
                report($exception);
                $liveRouterError = 'Live router could not be inspected; see application log.';
            }
        } else {
            $liveRouterError = 'A live-router comparison is not implemented for this service yet.';
        }

        $payload = [
            'mode' => 'read_only_shadow_check',
            'service' => $service,
            'network' => $network ? strtoupper((string) $network) : null,
            'live_router_providers' => $liveProviders,
            'live_router_note' => $liveRouterError,
            'registry_assignments' => $registry->all(),
            'eligible_registry_providers' => $registry
                ->where('registry_eligible', true)
                ->pluck('provider')
                ->values()
                ->all(),
            'safety' => [
                'purchase_submitted' => false,
                'provider_flags_changed' => false,
                'wallets_changed' => false,
                'transactions_changed' => false,
            ],
        ];

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        $this->info('Provider routing shadow check (read-only)');
        $this->line('Service: ' . $service);
        $this->line('Network: ' . ($network ? strtoupper((string) $network) : 'all'));
        $this->newLine();
        $this->line('Current live router: ' . ($liveProviders ? implode(' -> ', $liveProviders) : 'not available / not applicable'));

        if ($liveRouterError !== null) {
            $this->comment($liveRouterError);
        }

        $this->newLine();

        if ($registry->isEmpty()) {
            $this->warn('No provider service assignments found for this service/network.');
        } else {
            $this->table(
                ['Provider', 'Priority', 'Provider ON', 'Service ON', 'Configured', 'Health', 'Balance', 'Registry eligible', 'Why skipped'],
                $registry->map(fn (array $row) => [
                    $row['provider'],
                    $row['priority'],
                    $row['provider_enabled'] ? 'yes' : 'no',
                    $row['service_enabled'] ? 'yes' : 'no',
                    $row['configured'] ? 'yes' : 'no',
                    $row['health'],
                    $row['balance_verified'] ? $row['balance_status'] : 'not verified',
                    $row['registry_eligible'] ? 'yes (provisional)' : 'no',
                    $row['reasons'] ? implode('; ', $row['reasons']) : 'none',
                ])->all()
            );
        }

        $this->newLine();
        $this->comment('Safety: no purchase submitted; no provider flags, transactions, or wallets changed.');
        $this->comment('Note: registry eligibility is not proof of API connectivity, sufficient balance, pricing competitiveness, or adapter compatibility.');

        return self::SUCCESS;
    }
}
