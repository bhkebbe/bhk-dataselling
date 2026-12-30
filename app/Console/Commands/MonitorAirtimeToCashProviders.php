<?php

namespace App\Console\Commands;

use App\Services\AirtimeToCash\Providers\AirtimeToCashProviderHealthMonitor;
use Illuminate\Console\Command;

class MonitorAirtimeToCashProviders extends Command
{
    protected $signature = 'airtime-to-cash:monitor';

    protected $description = 'Check the read-only health of enabled Airtime-to-Cash providers';

    public function handle(AirtimeToCashProviderHealthMonitor $monitor): int
    {
        $summary = $monitor->run();

        $this->info('Airtime-to-Cash provider health check completed.');

        $this->table(
            ['Checked', 'Healthy', 'Degraded', 'Unavailable', 'Skipped'],
            [[
                $summary['checked'],
                $summary['healthy'],
                $summary['degraded'],
                $summary['unavailable'],
                $summary['skipped'],
            ]]
        );

        return self::SUCCESS;
    }
}
