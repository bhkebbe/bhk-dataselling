<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Services\Providers\ProviderAccountMonitor;
use Illuminate\Console\Command;

class MonitorApiProviders extends Command
{
    protected $signature = 'providers:monitor
        {--provider= : Check one enabled provider by code (accessvtu or smeapi)}';

    protected $description = 'Check account endpoint availability and provider configuration without changing purchase routing';

    public function handle(ProviderAccountMonitor $monitor): int
    {
        $query = ApiProvider::query()
            ->where('is_enabled', true)
            ->orderBy('code');

        $requested = $this->option('provider');

        if ($requested !== null && trim((string) $requested) !== '') {
            $query->where('code', strtolower(trim((string) $requested)));
        }

        $providers = $query->get();

        if ($providers->isEmpty()) {
            $this->warn('No enabled provider matched the monitoring request.');
            return self::SUCCESS;
        }

        $this->info('BHK provider account monitoring — READ ONLY');
        $this->line('SMEAPI uses its existing read-only account/profile GET endpoint.');
        $this->line('AccessVTU is checked for configuration only; no undocumented endpoint is called.');
        $this->line('Provider health metadata may be updated. Wallet balances, customer wallets, transactions and purchase routing are not changed.');

        $rows = [];

        foreach ($providers as $provider) {
            $result = $monitor->check($provider);

            $rows[] = [
                $result['provider'],
                $result['health'],
                $result['balance_status'],
                $result['balance'] === null
                    ? 'Not verified'
                    : number_format((float) $result['balance'], 2),
                ($result['response_ms'] ?? 0) . ' ms',
                $result['http_status'] ?? '—',
                $result['message'],
            ];

            if (!empty($result['numeric_paths'])) {
                $this->line(
                    'Numeric response field paths for '
                    . $result['provider']
                    . ': '
                    . implode(', ', $result['numeric_paths'])
                );

                $this->comment('Only field names are shown. Response values, API keys and raw response bodies are not displayed.');
            }
        }

        $this->table(
            ['Provider', 'Health', 'Balance Status', 'Balance (NGN)', 'Response', 'HTTP', 'Result'],
            $rows
        );

        $this->newLine();
        $this->comment('A healthy account endpoint does not prove sufficient provider funds or successful service fulfilment.');
        $this->comment('Provider wallet balances remain unverified until their exact response fields and currency are confirmed.');
        $this->comment('No provider enable flags, service assignments, purchase routing, customer wallets or financial transactions were changed.');

        return self::SUCCESS;
    }
}
