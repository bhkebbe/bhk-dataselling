<?php

namespace App\Console\Commands;

use App\Services\Providers\SmeApiService;
use Illuminate\Console\Command;
use Throwable;

class TestSmeApiConnection extends Command
{
    protected $signature = 'smeapi:test-connection';

    protected $description =
        'Safely test SME API authentication using a read-only data-plan request';

    public function handle(SmeApiService $smeApi): int
    {
        if (!$smeApi->isConfigured()) {
            $this->error(
                'SME API is not configured. Check your local .env settings.'
            );

            return self::FAILURE;
        }

        try {
            $plans = $smeApi->getDataPlans();
$this->line(
    'Provider status value: ' . ($plans['status'] ?? 'missing')
);

            
$dataPlans = $plans['data'] ?? [];

if (!is_array($dataPlans)) {
    $this->error('Unexpected data-plan structure.');
    return self::FAILURE;
}

$this->info('First five provider data plans:');

foreach (array_slice($dataPlans, 0, 5) as $plan) {
    if (!is_array($plan)) {
        continue;
    }

    $this->line(json_encode([
        'id' => $plan['id'] ?? null,
        'network_id' => $plan['network_id'] ?? null,
        'network' => $plan['network'] ?? null,
        'name' => $plan['name'] ?? null,
        'type' => $plan['type'] ?? null,
        'days' => $plan['days'] ?? null,
        'price' => $plan['price'] ?? null,
    ], JSON_UNESCAPED_SLASHES));
}

            $this->info('SME API returned an HTTP-success response.');
            $this->line(
                'Response format: ' . gettype($plans)
            );


            $this->line(
    'Top-level keys: ' . implode(', ', array_keys($plans))
);

foreach ($plans as $key => $value) {
    $this->line(
        'Section ' . $key . ' type: ' . gettype($value)
    );

    if (is_array($value)) {
        $this->line(
            'Section ' . $key . ' item count: ' . count($value)
        );

        $firstItem = reset($value);

        if (is_array($firstItem)) {
            $this->line(
                'First item field names: '
                . implode(', ', array_keys($firstItem))
            );
        }
    }
}

            $this->line(
                'Top-level item count: ' . count($plans)
            );

            $this->info(
                'No airtime or data purchase was submitted.'
            );

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);

            $this->error(
                'The read-only request failed. Check the Laravel log '
                . 'for diagnostic details; do not share credentials.'
            );

            return self::FAILURE;
        }
    }
}
