<?php

namespace App\Console\Commands;

use App\Models\DataPlan;
use App\Services\Providers\VtpassService;
use Illuminate\Console\Command;
use Throwable;

class SyncVtpassDataPlans extends Command
{
    protected $signature = 'vtpass:sync-data-plans {--service=mtn-data : VTpass service ID, e.g. mtn-data}';
    protected $description = 'Synchronize VTpass data variations into the local data-plan catalogue';

    public function handle(VtpassService $vtpass): int
    {
        try {
            $serviceId = strtolower(trim((string) $this->option('service')));
            $network = match ($serviceId) {
                'mtn-data' => 'MTN',
                default => null,
            };
            if ($network === null) {
                $this->error('This first integration currently supports the documented MTN data catalogue only.');
                return self::FAILURE;
            }

            $variations = $vtpass->getDataPlans($serviceId);
            $seen = [];
            $count = 0;
            foreach ($variations as $variation) {
                $code = trim((string) ($variation['variation_code'] ?? ''));
                $price = $variation['variation_amount'] ?? null;
                $name = trim((string) ($variation['name'] ?? ''));
                if ($code === '' || !is_numeric($price) || (float) $price <= 0 || $name === '') continue;
                // VTpass may repeat a variation code; keep the first valid catalogue entry.
                if (isset($seen[$code])) continue;
                $seen[$code] = true;
                $providerPrice = round((float) $price, 2);
                $plan = DataPlan::firstOrNew(['provider' => 'vtpass', 'variation_id' => $code]);
                $plan->network = $network;
                $plan->network_code = $serviceId;
                $plan->plan_name = $name;

                // Extract validity only when explicitly stated in the provider plan name.
                if (preg_match('/\b(\d+\s*(?:day|days|week|weeks|month|months))\b/i', $name, $durationMatch)) {
                    $plan->validity = trim($durationMatch[1]);
                }
                $plan->provider_price = $providerPrice;
                $plan->availability = 'Available';
                if (!$plan->exists || (float) $plan->selling_price <= 0) $plan->selling_price = $providerPrice;
                $plan->status = 'active';
                $plan->save();
                $count++;
            }
            $this->info("Synchronized {$count} unique VTpass {$network} data variations.");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
