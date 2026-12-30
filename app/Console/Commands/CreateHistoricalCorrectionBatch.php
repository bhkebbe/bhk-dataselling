<?php

namespace App\Console\Commands;

use App\Models\AirtimeTransaction;
use App\Models\HistoricalReconciliationBatch;
use App\Models\User;
use App\Models\WalletFunding;
use App\Models\WalletTransfer;
use App\Services\Treasury\Reconciliation\HistoricalCorrectionPlanner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CreateHistoricalCorrectionBatch extends Command
{
    protected $signature = 'treasury:historical-corrections-create';

    protected $description = 'Create the approved draft historical correction batch';

    public function handle(HistoricalCorrectionPlanner $planner): int
    {
        try {
            $result = DB::transaction(function () use ($planner) {
                $admin = User::query()->findOrFail(20);

                if ($admin->role !== 'admin') {
                    throw new RuntimeException(
                        'User ID 20 is no longer an administrator.'
                    );
                }

                if (
                    HistoricalReconciliationBatch::query()->exists()
                    || DB::table('historical_reconciliation_items')->exists()
                ) {
                    throw new RuntimeException(
                        'Reconciliation records already exist. Creation stopped.'
                    );
                }

                $batch = HistoricalReconciliationBatch::create([
                    'batch_reference' => 'HRCB-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                    'title' => 'Historical Financial Reconciliation - December 2026',
                    'description' => 'Approved historical correction batch covering five Paystack wallet fundings, two wallet transfers, and nine eligible failed Airtime transactions. Airtime transaction ID 6 is excluded for manual review. Draft only; no financial postings are authorised by this creation.',
                    'correction_category' => 'historical_reconciliation',
                    'status' => 'draft',
                    'currency' => 'NGN',
                    'item_count' => 0,
                    'created_by' => $admin->id,
                ]);

                $count = 0;

                foreach ([15, 19, 20, 22, 25] as $id) {
                    $source = WalletFunding::query()->findOrFail($id);

                    $planner->addItem(
                        $batch,
                        $source,
                        'wallet_funding_journal',
                        'paystack.wallet_funding',
                        (string) $source->reference,
                        (string) $source->amount,
                        $this->snapshot($source, [
                            'id', 'user_id', 'wallet_id', 'reference',
                            'provider', 'provider_reference', 'amount',
                            'currency', 'status', 'metadata', 'paid_at',
                        ]),
                        (string) $source->reference
                    );

                    $count++;
                }

                foreach ([1, 2] as $id) {
                    $source = WalletTransfer::query()->findOrFail($id);

                    $planner->addItem(
                        $batch,
                        $source,
                        'wallet_transfer_journal',
                        'wallet.transfer',
                        (string) $source->reference,
                        (string) $source->amount,
                        $this->snapshot($source, [
                            'id', 'reference', 'sender_user_id',
                            'recipient_user_id', 'sender_wallet_id',
                            'recipient_wallet_id', 'amount', 'status',
                            'completed_at',
                        ]),
                        (string) $source->reference
                    );

                    $count++;
                }

                foreach ([2, 3, 4, 5, 7, 8, 9, 11, 12] as $id) {
                    $source = AirtimeTransaction::query()->findOrFail($id);
                    $amount = (string) (
                        $source->charged_amount ?? $source->amount
                    );

                    $snapshot = $this->snapshot($source, [
                        'id', 'user_id', 'reference', 'network',
                        'phone_number', 'amount', 'charged_amount',
                        'status', 'provider', 'provider_reference',
                        'provider_response', 'resolution_note',
                        'refund_reference', 'resolved_by', 'resolved_at',
                    ]);

                    $planner->addItem(
                        $batch,
                        $source,
                        'airtime_purchase_debit_journal',
                        'service.purchase_debit',
                        'SERVICE-PURCHASE-AIRTIME-' . $source->id,
                        $amount,
                        $snapshot,
                        (string) $source->reference
                    );

                    $count++;

                    $planner->addItem(
                        $batch,
                        $source,
                        'airtime_failure_refund_journal',
                        'service.delivery_failure',
                        'SERVICE-FAILED-AIRTIME-' . $source->id,
                        $amount,
                        $snapshot,
                        (string) $source->refund_reference
                    );

                    $count++;
                }

                if ($count !== 25 || (int) $batch->fresh()->item_count !== 25) {
                    throw new RuntimeException(
                        'Expected exactly 25 correction items; transaction cancelled.'
                    );
                }

                return [
                    'id' => $batch->id,
                    'reference' => $batch->batch_reference,
                    'items' => $count,
                    'created_by' => $admin->id,
                ];
            }, 3);

            $this->info('DRAFT HISTORICAL CORRECTION BATCH CREATED');
            $this->line('Batch ID: ' . $result['id']);
            $this->line('Reference: ' . $result['reference']);
            $this->line('Items created: ' . $result['items']);
            $this->line('Created by admin ID: ' . $result['created_by']);
            $this->warn('Status: DRAFT — no financial postings made.');

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('Batch creation failed: ' . $exception->getMessage());
            $this->warn('The database transaction was rolled back.');

            return self::FAILURE;
        }
    }

    private function snapshot($source, array $fields): array
    {
        $snapshot = [];

        foreach ($fields as $field) {
            $snapshot[$field] = $source->getAttribute($field);
        }

        return $snapshot;
    }
}
