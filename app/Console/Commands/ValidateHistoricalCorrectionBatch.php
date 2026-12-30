<?php

namespace App\Console\Commands;

use App\Models\HistoricalReconciliationBatch;
use App\Services\Treasury\Reconciliation\HistoricalCorrectionValidator;
use Illuminate\Console\Command;
use RuntimeException;

class ValidateHistoricalCorrectionBatch extends Command
{
    protected $signature = 'treasury:historical-corrections-validate {batch=1}';

    protected $description = 'Validate all items in a historical correction batch';

    public function handle(HistoricalCorrectionValidator $validator): int
    {
        $batch = HistoricalReconciliationBatch::query()
            ->with('items')
            ->find($this->argument('batch'));

        if (!$batch) {
            $this->error('Batch not found.');
            return self::FAILURE;
        }

        if ($batch->batch_reference !== 'HRCB-20261210-B2UNDBVO') {
            $this->error('Unexpected batch reference. Validation stopped.');
            return self::FAILURE;
        }

        if ($batch->status !== 'draft') {
            $this->error('Only this draft batch can be validated.');
            return self::FAILURE;
        }

        if ($batch->items->count() !== 25 || (int) $batch->item_count !== 25) {
            $this->error('Expected exactly 25 items. Validation stopped.');
            return self::FAILURE;
        }

        if ($batch->approvals()->exists()) {
            $this->error('Approvals already exist. Validation stopped.');
            return self::FAILURE;
        }

        $valid = 0;
        $invalid = 0;

        $this->info('VALIDATING HISTORICAL CORRECTION BATCH');
        $this->line('Batch: ' . $batch->batch_reference);
        $this->line('Items: ' . $batch->items->count());
        $this->line('Financial execution: DISABLED');
        $this->newLine();

        foreach ($batch->items->sortBy('id') as $item) {
            try {
                $result = $validator->validate($item);

                if ($result['valid'] ?? false) {
                    $valid++;
                    $this->info(
                        'VALID: ' . $item->correction_reference .
                        ' | ' . $item->correction_type .
                        ' | Source ID ' . $item->source_id
                    );
                } else {
                    $invalid++;
                    $this->error(
                        'INVALID: ' . $item->correction_reference .
                        ' | ' . implode('; ', $result['errors'] ?? [])
                    );
                }
            } catch (\Throwable $exception) {
                $invalid++;
                $this->error(
                    'ERROR: ' . $item->correction_reference .
                    ' | ' . $exception->getMessage()
                );
            }
        }

        $this->newLine();
        $this->info('VALIDATION SUMMARY');
        $this->line('Valid: ' . $valid);
        $this->line('Invalid: ' . $invalid);
        $this->line('Total processed: ' . ($valid + $invalid));
        $this->line('Batch status remains: ' . $batch->fresh()->status);
        $this->line('No journal entries or wallet movements were created.');

        return $invalid === 0 ? self::SUCCESS : self::FAILURE;
    }
}
