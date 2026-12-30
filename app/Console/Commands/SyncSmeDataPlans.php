<?php

namespace App\Console\Commands;

use App\Models\DataPlan;
use App\Services\Providers\SmeApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncSmeDataPlans extends Command
{
    protected $signature = 'smeapi:sync-data-plans';

    protected $description =
        'Synchronise SME API data plans without enabling purchases';

    public function handle(SmeApiService $smeApi): int
    {
        if (!$smeApi->isConfigured()) {
            $this->error('SME API is not configured.');

            return self::FAILURE;
        }

        try {
            $response = $smeApi->getDataPlans();
        } catch (Throwable $e) {
            report($e);

            $this->error(
                'Unable to retrieve SME API data plans. '
                . 'Check the Laravel log for details.'
            );

            return self::FAILURE;
        }

        if (
            ($response['status'] ?? null) !== 'success'
            || !isset($response['data'])
            || !is_array($response['data'])
        ) {
            $this->error(
                'Unexpected SME API response. No plans were changed.'
            );

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        try {
            DB::transaction(function () use (
                $response,
                &$created,
                &$updated,
                &$skipped
            ) {
                foreach ($response['data'] as $item) {
                    if (!is_array($item)) {
                        $skipped++;
                        continue;
                    }

                    $providerId = $item['id'] ?? null;
                    $networkId = $item['network_id'] ?? null;
                    $network = trim((string) ($item['network'] ?? ''));
                    $name = trim((string) ($item['name'] ?? ''));
                    $type = trim((string) ($item['type'] ?? ''));
                    $days = trim((string) ($item['days'] ?? ''));
                    $price = $item['price'] ?? null;

                    if (
                        !is_numeric($providerId)
                        || (int) $providerId <= 0
                        || !is_numeric($networkId)
                        || $network === ''
                        || $name === ''
                        || !is_numeric($price)
                        || (float) $price < 0
                    ) {
                        $skipped++;
                        continue;
                    }

                    $networkKey = strtolower($network);

                    $canonicalNetwork = match ($networkKey) {
                        'mtn' => 'MTN',
                        'airtel' => 'Airtel',
                        'glo' => 'Glo',
                        '9mobile', 'etisalat' => '9mobile',
                        default => null,
                    };

                    // Do not import unsupported network names.
                    if ($canonicalNetwork === null) {
                        $skipped++;
                        continue;
                    }

                    $parts = array_filter([
                        $name,
                        $type,
                        $days,
                    ], fn ($value) => $value !== '');

                    $planName = implode(' - ', $parts);

                    $plan = DataPlan::query()
                        ->where('provider', 'smeapi')
                        ->where('variation_id', (string) $providerId)
                        ->first();

                    $attributes = [
                        'provider' => 'smeapi',
                        'variation_id' => (string) $providerId,
                        'network' => $canonicalNetwork,
                        'network_code' => (string) $networkId,
                        'plan_name' => $planName,
                        'provider_price' => round((float) $price, 2),
                        'availability' => 'Available',
                    ];

                    // Update validity only when SMEAPI supplies a usable value.
                    // This preserves manually entered validity when days is empty.
                    if ($days !== '') {
                        $attributes['validity'] = $days;
                    }

                    if ($plan) {
                        // Preserve admin pricing, commission and status.
                        $plan->fill($attributes)->save();
                        $updated++;
                    } else {
                        // Never expose a new plan at a zero selling price.
                        DataPlan::create(array_merge($attributes, [
                            'selling_price' => 0,
                            'commission_rate' => 0,
                            'commission_amount' => 0,
                            'status' => 'inactive',
                        ]));

                        $created++;
                    }
                }
            });
        } catch (Throwable $e) {
            report($e);

            $this->error(
                'Synchronisation failed. The database transaction '
                . 'was rolled back.'
            );

            return self::FAILURE;
        }

        $this->info('SME API catalogue synchronisation completed.');
        $this->line("New plans created: {$created}");
        $this->line("Existing plans updated: {$updated}");
        $this->line("Invalid or unsupported plans skipped: {$skipped}");
        $this->warn(
            'New plans remain inactive until selling prices are configured.'
        );

        return self::SUCCESS;
    }
}
