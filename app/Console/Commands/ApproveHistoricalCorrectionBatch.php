<?php

namespace App\Console\Commands;

use App\Models\HistoricalReconciliationApproval;
use App\Models\HistoricalReconciliationBatch;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApproveHistoricalCorrectionBatch extends Command
{
    protected $signature = 'treasury:historical-corrections-approve {batch=1}';

    protected $description = 'Approve all validated items in the historical correction batch';

    public function handle(): int
    {
        try {
            $result = DB::transaction(function () {
                $batch = HistoricalReconciliationBatch::query()
                    ->lockForUpdate()
                    ->with('items')
                    ->findOrFail($this->argument('batch'));

                if ($batch->batch_reference !== 'HRCB-20261210-B2UNDBVO') {
                    throw new RuntimeException('Unexpected batch reference.');
                }

                if ($batch->status !== 'draft') {
                    throw new RuntimeException('Batch is not in draft status.');
                }

                $admin = User::query()->findOrFail(20);

                if ($admin->role !== 'admin') {
                    throw new RuntimeException('User ID 20 is not an administrator.');
                }

                if ($batch->items->count() !== 25 || (int) $batch->item_count !== 25) {
                    throw new RuntimeException('Expected exactly 25 items.');
                }

                if ($batch->approvals()->exists()) {
                    throw new RuntimeException('Approval records already exist.');
                }

                foreach ($batch->items as $item) {
                    if ($item->validation_status !== 'valid') {
                        throw new RuntimeException(
                            'Item ' . $item->id . ' is not valid.'
                        );
                    }

                    $snapshot = $item->proposed_snapshot;

                    if (!is_array($snapshot) || empty($item->snapshot_hash)) {
                        throw new RuntimeException(
                            'Item ' . $item->id . ' has an invalid snapshot.'
                        );
                    }

                    $encoded = json_encode(
                        $snapshot,
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                    );

                    $currentHash = hash('sha256', $encoded);

                    if (!hash_equals((string) $item->snapshot_hash, $currentHash)) {
                        throw new RuntimeException(
                            'Snapshot hash mismatch for item ' . $item->id . '.'
                        );
                    }
                }

                $created = 0;

                foreach ($batch->items as $item) {
                    HistoricalReconciliationApproval::create([
                        'batch_id' => $batch->id,
                        'item_id' => $item->id,
                        'approver_id' => $admin->id,
                        'approval_level' => 1,
                        'decision' => 'approved',
                        'comments' => 'Approved after successful historical correction validation. Snapshot hash verified.',
                        'approved_snapshot_hash' => $item->snapshot_hash,
                        'decided_at' => now(),
                    ]);

                    $created++;
                }

                if ($created !== 25) {
                    throw new RuntimeException('Expected 25 approvals.');
                }

                return [
                    'batch_id' => $batch->id,
                    'reference' => $batch->batch_reference,
                    'approvals' => $created,
                    'approver_id' => $admin->id,
                ];
            }, 3);

            $this->info('HISTORICAL CORRECTION APPROVALS CREATED');
            $this->line('Batch: ' . $result['reference']);
            $this->line('Approvals: ' . $result['approvals']);
            $this->line('Approver admin ID: ' . $result['approver_id']);
            $this->warn('No financial execution or journal posting performed.');

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('Approval failed: ' . $exception->getMessage());
            $this->warn('The database transaction was rolled back.');

            return self::FAILURE;
        }
    }
}
