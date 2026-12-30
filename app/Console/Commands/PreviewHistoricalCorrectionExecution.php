<?php

namespace App\Console\Commands;

use App\Models\HistoricalReconciliationBatch;
use Illuminate\Console\Command;

class PreviewHistoricalCorrectionExecution extends Command
{
    protected $signature = 'treasury:historical-corrections-execution-preview {batch=1}';

    protected $description = 'Read-only pre-execution checks for an approved historical correction batch';

    public function handle(): int
    {
        $batch = HistoricalReconciliationBatch::with([
            'items.approvals',
            'items.journalEntry',
        ])->find($this->argument('batch'));

        if (!$batch) {
            $this->error('Historical correction batch not found.');
            return self::FAILURE;
        }

        $items = $batch->items;
        $approvalCount = $batch->approvals()
            ->where('decision', 'approved')
            ->count();

        $hashMismatches = 0;
        $missingApprovals = 0;
        $alreadyExecuted = 0;
        $pending = 0;
        $types = [];

        foreach ($items as $item) {
            $snapshotHash = hash(
                'sha256',
                json_encode(
                    $item->proposed_snapshot ?? [],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                )
            );

            if (!hash_equals((string) $item->snapshot_hash, $snapshotHash)) {
                $hashMismatches++;
            }

            $approval = $item->approvals->first(
                fn ($approval) =>
                    $approval->decision === 'approved'
                    && $approval->approval_level === 1
                    && hash_equals(
                        (string) $approval->approved_snapshot_hash,
                        $snapshotHash
                    )
            );

            if (!$approval) {
                $missingApprovals++;
            }

            if ($item->status === 'executed') {
                $alreadyExecuted++;
            } else {
                $pending++;
            }

            $types[$item->correction_type] =
                ($types[$item->correction_type] ?? 0) + 1;
        }

        $this->newLine();
        $this->info('HISTORICAL CORRECTION EXECUTION PREVIEW');
        $this->line('Batch: ' . $batch->batch_reference);
        $this->line('Status: ' . $batch->status);
        $this->line('Category: ' . $batch->correction_category);
        $this->line('Currency: ' . $batch->currency);
        $this->line('Items: ' . $items->count());
        $this->line('Approved records: ' . $approvalCount);
        $this->line('Already executed: ' . $alreadyExecuted);
        $this->line('Not yet executed: ' . $pending);
        $this->line('Snapshot hash mismatches: ' . $hashMismatches);
        $this->line('Items missing matching approval: ' . $missingApprovals);

        $this->newLine();
        $this->info('CORRECTION BREAKDOWN');

        foreach ($types as $type => $count) {
            $this->line("{$type}: {$count}");
        }

        $this->newLine();
        $this->table(
            ['ID', 'Correction', 'Source ID', 'Amount (NGN)', 'Status', 'Journal'],
            $items->map(fn ($item) => [
                $item->id,
                $item->correction_type,
                $item->source_id,
                number_format((float) $item->proposed_amount, 2),
                $item->status,
                $item->journal_entry_id ?? '-',
            ])->all()
        );

        $ready = $batch->status === 'draft'
            && $items->count() === 25
            && $approvalCount === 25
            && $hashMismatches === 0
            && $missingApprovals === 0;

        $this->newLine();

        if ($ready) {
            $this->info('STRUCTURAL CHECKS PASSED. This preview has not posted anything.');
            return self::SUCCESS;
        }

        $this->warn('PRE-EXECUTION CHECKS FAILED OR NEED REVIEW. Do not execute this batch.');
        return self::FAILURE;
    }
}
