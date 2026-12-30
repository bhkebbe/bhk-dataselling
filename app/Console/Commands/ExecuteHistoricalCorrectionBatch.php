<?php

namespace App\Console\Commands;

use App\Models\HistoricalReconciliationBatch;
use App\Services\Treasury\Reconciliation\HistoricalCorrectionExecutor;
use Illuminate\Console\Command;
use Throwable;

class ExecuteHistoricalCorrectionBatch extends Command
{
    protected $signature = 'treasury:historical-corrections-execute
        {batch=1}
        {--reference= : Exact approved batch reference}
        {--approved-by= : Administrator ID who approved the batch}
        {--confirm= : Must equal POST-HISTORICAL-CORRECTIONS}';

    protected $description = 'Execute an approved historical correction batch with explicit safeguards';

    public function handle(HistoricalCorrectionExecutor $executor): int
    {
        $batch = HistoricalReconciliationBatch::find($this->argument('batch'));

        if (!$batch) {
            $this->error('Historical correction batch not found.');
            return self::FAILURE;
        }

        $reference = trim((string) $this->option('reference'));
        $approvedBy = filter_var(
            $this->option('approved-by'),
            FILTER_VALIDATE_INT
        );

        if ($reference === '') {
            $this->error('The exact --reference option is required.');
            return self::FAILURE;
        }

        if (!$approvedBy || $approvedBy < 1) {
            $this->error('A valid --approved-by administrator ID is required.');
            return self::FAILURE;
        }

        if ($this->option('confirm') !== 'POST-HISTORICAL-CORRECTIONS') {
            $this->error('Execution blocked. The exact confirmation token is required.');
            $this->line('Required token: POST-HISTORICAL-CORRECTIONS');
            return self::FAILURE;
        }

        if (!hash_equals((string) $batch->batch_reference, $reference)) {
            $this->error('Batch reference mismatch. Execution blocked.');
            return self::FAILURE;
        }

        $this->warn('FINANCIAL JOURNAL POSTING IS ABOUT TO BEGIN.');
        $this->line('Batch: ' . $batch->batch_reference);
        $this->line('Administrator: ' . $approvedBy);
        $this->line('Items: ' . $batch->items()->count());

        try {
            $result = $executor->executeBatch(
                (int) $batch->id,
                $reference,
                (int) $approvedBy
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Execution stopped: ' . $exception->getMessage());
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('EXECUTION RESULT');
        $this->table(
            ['Metric', 'Result'],
            [
                ['Total items', $result['total']],
                ['Executed now', $result['executed']],
                ['Already executed', $result['already_executed']],
                ['Failed', $result['failed']],
                ['Remaining', $result['remaining']],
                ['Batch status', $result['batch_status']],
            ]
        );

        foreach ($result['items'] as $item) {
            $label = sprintf(
                'Item %s (%s): %s',
                $item['item_id'],
                $item['correction_reference'],
                $item['status']
            );

            if (isset($item['error'])) {
                $this->error($label . ' — ' . $item['error']);
            } else {
                $this->line($label . ' — Journal ID: ' . ($item['journal_id'] ?? '-'));
            }
        }

        return $result['failed'] === 0 && $result['remaining'] === 0
            ? self::SUCCESS
            : self::FAILURE;
    }
}
