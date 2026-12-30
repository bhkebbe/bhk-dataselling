<?php

namespace App\Console\Commands;

use App\Models\AirtimeToCashProvider;
use App\Services\AirtimeToCash\AirtimeToCashBalanceMonitor;
use Illuminate\Console\Command;
use Throwable;

class MonitorAirtimeToCashBalances extends Command
{
    protected $signature = 'airtime-to-cash:monitor-balances';

    protected $description = 'Check and record read-only Airtime-to-Cash provider wallet balances';

    public function handle(AirtimeToCashBalanceMonitor $monitor): int
    {
        $summary = [
            'checked' => 0,
            'healthy' => 0,
            'low' => 0,
            'unavailable' => 0,
            'unsupported' => 0,
            'errors' => 0,
        ];

        AirtimeToCashProvider::query()
            ->where('is_enabled', true)
            ->orderBy('id')
            ->chunkById(100, function ($providers) use ($monitor, &$summary): void {
                foreach ($providers as $provider) {
                    try {
                        $result = $monitor->checkProvider($provider);
                        $status = $result['status'] ?? null;

                        $summary['checked']++;

                        if (array_key_exists($status, $summary)) {
                            $summary[$status]++;
                        } else {
                            $summary['errors']++;
                            $this->warn(
                                "Provider {$provider->name}: returned an unrecognized balance status."
                            );
                        }
                    } catch (Throwable $exception) {
                        $summary['errors']++;

                        report($exception);

                        $this->error(
                            "Provider {$provider->name}: balance check could not be completed."
                        );
                    }
                }
            });

        $this->info('Airtime-to-Cash balance monitoring completed.');

        $this->table(
            ['Checked', 'Healthy', 'Low', 'Unavailable', 'Unsupported', 'Errors'],
            [[
                $summary['checked'],
                $summary['healthy'],
                $summary['low'],
                $summary['unavailable'],
                $summary['unsupported'],
                $summary['errors'],
            ]]
        );

        return $summary['errors'] > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
