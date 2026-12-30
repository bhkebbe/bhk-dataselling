<?php

namespace App\Console\Commands;

use App\Models\DataPlan;
use App\Services\Providers\VtuNgService;
use Illuminate\Console\Command;
use Throwable;

class SyncDataPlans extends Command
{
    protected $signature = 'vtu:sync-data-plans
                            {--network= : Sync only one network}';

    protected $description =
        'Synchronize data plans from VTU.ng';

    public function handle(
        VtuNgService $vtu
    ): int {
        try {
            $network = $this->option('network');

            $plans = $vtu->getDataVariations($network);

            $count = 0;

            foreach ($plans as $plan) {
                $variationId = $plan['variation_id'] ?? null;

                if (!$variationId) {
                    continue;
                }

                $providerPrice = (float) (
                    $plan['price'] ?? 0
                );

                if ($providerPrice <= 0) {
                    continue;
                }

                $networkCode = strtolower(
                    $plan['service_id'] ?? ''
                );

                $networkName = $plan['service_name']
                    ?? strtoupper($networkCode);

                $planName = $plan['data_plan']
                    ?? 'Data Plan';

                $dataPlan = DataPlan::updateOrCreate(
                    [
                        'provider' => 'vtu.ng',
                        'variation_id' => (string) $variationId,
                    ],
                    [
                        'network' => $networkName,
                        'network_code' => $networkCode,
                        'plan_name' => $planName,
                        'provider_price' => $providerPrice,
                        'availability' =>
                            $plan['availability'] ?? null,
                    ]
                );

                /*
                 * IMPORTANT:
                 * Do not overwrite selling_price here.
                 *
                 * Admin controls our selling price.
                 */

                if (!$dataPlan->selling_price) {
                    $dataPlan->selling_price =
                        $providerPrice;

                    $dataPlan->save();
                }

                $count++;
            }

            $this->info(
                "{$count} data plans synchronized successfully."
            );

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}