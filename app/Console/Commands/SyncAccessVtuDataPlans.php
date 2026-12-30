<?php

namespace App\Console\Commands;

use App\Models\DataPlan;
use App\Services\Providers\AccessVtuConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class SyncAccessVtuDataPlans extends Command
{
    protected $signature = 'accessvtu:sync-data-plans
                            {--dry-run : Preview changes without modifying the database}';

    protected $description = 'Synchronise AccessVTU data plans without overwriting existing admin pricing or activation settings.';

    public function handle(): int
    {
        $configuration = app(AccessVtuConfiguration::class);

        if (!$configuration->isConfigured() || !$configuration->isEnabled()) {
            $this->error('AccessVTU must be correctly configured and enabled in the Admin Portal. No database changes were made.');

            return self::FAILURE;
        }

        $baseUrl = $configuration->baseUrl();
        $apiKey = $configuration->apiKey();

        $this->info('Connecting to the AccessVTU data catalogue...');

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'Authorization' => 'Token ' . $apiKey,
                ])
                ->connectTimeout(10)
                ->timeout(25)
                ->get($baseUrl . '/data_plans');

            if (! $response->successful()) {
                $this->error('AccessVTU returned HTTP ' . $response->status() . '. No database changes were made.');

                return self::FAILURE;
            }

            $payload = $response->json();

            if (array_is_list($payload)) {
                $plans = $payload;
            } elseif (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
                $plans = $payload['data'];
            } else {
                $this->error('The AccessVTU response has an unsupported structure. No database changes were made.');

                return self::FAILURE;
            }

            if (! array_is_list($plans) || count($plans) === 0) {
                $this->error('The AccessVTU catalogue is empty or invalid. No database changes were made.');

                return self::FAILURE;
            }
        } catch (Throwable $e) {
            report($e);

            $this->error('Unable to retrieve the AccessVTU catalogue. No database changes were made.');

            return self::FAILURE;
        }

        $validPlans = [];
        $seenIds = [];
        $skipped = 0;

        foreach ($plans as $item) {
            if (! is_array($item)) {
                $skipped++;
                continue;
            }

            $planId = $item['plan_id'] ?? null;
            $networkInput = trim((string) ($item['network'] ?? ''));
            $price = $item['price'] ?? null;
            $priceString = is_string($price) || is_int($price) || is_float($price)
                ? trim((string) $price)
                : '';

            if (
                ! is_numeric($planId)
                || (int) $planId <= 0
                || (string) (int) $planId !== (string) $planId
                || $networkInput === ''
                || ! preg_match('/^\\d{1,13}(?:\\.\\d{1,2})?$/D', $priceString)
                || ! preg_match('/[1-9]/', $priceString)
            ) {
                $skipped++;
                continue;
            }

            // Preserve exact decimal provider prices without floating-point rounding.
            [$priceWhole, $priceFraction] = array_pad(explode('.', $priceString, 2), 2, '');
            $priceWhole = ltrim($priceWhole, '0');
            $priceWhole = $priceWhole === '' ? '0' : $priceWhole;
            $normalisedProviderPrice = $priceWhole . '.' . str_pad($priceFraction, 2, '0');

            $networkKey = preg_replace('/[^a-z0-9]/', '', strtolower($networkInput));

            $network = match ($networkKey) {
                'mtn' => 'MTN',
                'airtel' => 'Airtel',
                'glo' => 'Glo',
                '9mobile', 'etisalat' => '9mobile',
                default => null,
            };

            if ($network === null) {
                $skipped++;
                continue;
            }

            $variationId = (string) (int) $planId;

            if (isset($seenIds[$variationId])) {
                $skipped++;
                continue;
            }

            $seenIds[$variationId] = true;

            $providerDay = trim((string) ($item['day'] ?? ''));
            $validity = '';

            if ($providerDay !== '') {
                $validity = $providerDay;

                if (preg_match('/^\\d+$/D', $providerDay)) {
                    $days = (int) $providerDay;
                    $validity = $days . ($days === 1 ? ' Day' : ' Days');
                }
            } else {
                // AccessVTU may encode duration as the final number in its
                // plan name/type instead of providing the separate day field.
                $durationSource = trim(
                    (string) ($item['name'] ?? '') . ' ' .
                    (string) ($item['type'] ?? '')
                );

                if (preg_match('/(?:^|\\s[-–]\\s*)(\\d{1,3})\\s*$/u', $durationSource, $durationMatch)) {
                    $days = (int) $durationMatch[1];

                    if ($days > 0) {
                        $validity = $days . ($days === 1 ? ' Day' : ' Days');
                    }
                }
            }

            $nameParts = [
                trim((string) ($item['name'] ?? '')),
                trim((string) ($item['datasize'] ?? '')),
                trim((string) ($item['type'] ?? '')),
                $providerDay,
            ];

            $uniqueParts = [];
            $seenParts = [];

            foreach ($nameParts as $part) {
                if ($part === '') {
                    continue;
                }

                $key = strtolower($part);

                if (! isset($seenParts[$key])) {
                    $seenParts[$key] = true;
                    $uniqueParts[] = $part;
                }
            }

            if ($uniqueParts === []) {
                $skipped++;
                continue;
            }

            $planName = substr(implode(' - ', $uniqueParts), 0, 255);

            // Extract validity from the final assembled plan name when the
            // provider does not supply a separate duration field.
            if ($validity === '') {
                if (preg_match('/\\b(\\d+)\\s*(days?|weeks?|months?)\\b/i', $planName, $durationMatch)) {
                    $validity = (int) $durationMatch[1] . ' ' . ucfirst(strtolower($durationMatch[2]));
                } elseif (preg_match('/(?:^|\\s[-–]\\s*)(\\d{1,3})\\s*$/u', $planName, $durationMatch)) {
                    $days = (int) $durationMatch[1];

                    if ($days > 0) {
                        $validity = $days . ($days === 1 ? ' Day' : ' Days');
                    }
                }
            }

            $validPlans[] = [
                'variation_id' => $variationId,
                'network' => $network,
                'network_code' => $networkKey,
                'plan_name' => $planName,
                'validity' => $validity !== '' ? $validity : null,
                'provider_price' => $normalisedProviderPrice,
                'availability' => 'Available',
            ];
        }

        if ($validPlans === []) {
            $this->error('No valid plans were found in the API response. No database changes were made.');

            return self::FAILURE;
        }

        $this->info('Valid plans received: ' . count($validPlans));
        $this->line('Invalid or duplicate plans skipped: ' . $skipped);

        if ($this->option('dry-run')) {
            $created = 0;
            $updated = 0;

            foreach ($validPlans as $plan) {
                $exists = DataPlan::query()
                    ->where('provider', 'accessvtu')
                    ->where('variation_id', $plan['variation_id'])
                    ->exists();

                $exists ? $updated++ : $created++;
            }

            $this->newLine();
            $this->info('DRY RUN — no database records were changed.');
            $this->line('Plans that would be created: ' . $created);
            $this->line('Existing plans that would be updated: ' . $updated);
            $this->line('Existing selling prices, commissions and activation statuses will be preserved.');

            return self::SUCCESS;
        }

        $created = 0;
        $updated = 0;

        try {
            DB::transaction(function () use ($validPlans, &$created, &$updated) {
                foreach ($validPlans as $plan) {
                    $existing = DataPlan::query()
                        ->where('provider', 'accessvtu')
                        ->where('variation_id', $plan['variation_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        $existingAttributes = [
                            'network' => $plan['network'],
                            'network_code' => $plan['network_code'],
                            'plan_name' => $plan['plan_name'],
                            'provider_price' => $plan['provider_price'],
                            'availability' => $plan['availability'],
                        ];

                        if ($plan['validity'] !== null) {
                            $existingAttributes['validity'] = $plan['validity'];
                        }

                        $existing->fill($existingAttributes);

                        $existing->save();
                        $updated++;

                        continue;
                    }

                    DataPlan::create([
                        'provider' => 'accessvtu',
                        'variation_id' => $plan['variation_id'],
                        'network' => $plan['network'],
                        'network_code' => $plan['network_code'],
                        'plan_name' => $plan['plan_name'],
                        'validity' => $plan['validity'],
                        'provider_price' => $plan['provider_price'],
                        'selling_price' => 0,
                        'commission_rate' => 0,
                        'commission_amount' => 0,
                        'status' => 'inactive',
                        'availability' => $plan['availability'],
                    ]);

                    $created++;
                }
            });
        } catch (Throwable $e) {
            report($e);

            $this->error('Synchronisation failed. The database transaction was rolled back.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('AccessVTU data catalogue synchronisation completed.');
        $this->line('New plans created: ' . $created);
        $this->line('Existing plans updated: ' . $updated);
        $this->line('Invalid or duplicate plans skipped: ' . $skipped);
        $this->comment('New plans remain inactive until an administrator sets their selling prices and activates them.');

        return self::SUCCESS;
    }
}
