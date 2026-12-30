<?php

namespace App\Services\Treasury\Reconciliation;

use App\Models\HistoricalReconciliationBatch;
use App\Models\HistoricalReconciliationItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class HistoricalCorrectionPlanner
{
    public function addItem(
        HistoricalReconciliationBatch $batch,
        Model $source,
        string $correctionType,
        string $financialEventType,
        string $financialEventReference,
        string $amount,
        array $snapshot,
        ?string $originalReference = null
    ): HistoricalReconciliationItem {
        return DB::transaction(function () use (
            $batch,
            $source,
            $correctionType,
            $financialEventType,
            $financialEventReference,
            $amount,
            $snapshot,
            $originalReference
        ) {
            $lockedBatch = HistoricalReconciliationBatch::query()
                ->lockForUpdate()
                ->findOrFail($batch->getKey());

            if ($lockedBatch->status !== 'draft') {
                throw new RuntimeException(
                    'Correction items can only be added to a draft batch.'
                );
            }

            if (!preg_match('/^(?:0|[1-9][0-9]*)\.[0-9]{2}$/', $amount)
                || bccomp($amount, '0.00', 2) <= 0) {
                throw new RuntimeException('The proposed correction amount is invalid.');
            }

            if (
                trim($financialEventType) === ''
                || strlen($financialEventType) > 100
                || trim($financialEventReference) === ''
                || strlen($financialEventReference) > 150
                || trim($correctionType) === ''
                || strlen($correctionType) > 64
            ) {
                throw new RuntimeException(
                    'Correction type or financial event details are invalid or exceed their permitted lengths.'
                );
            }

            if (!$source->exists || !$source->getKey()) {
                throw new RuntimeException(
                    'A persisted source record is required for a historical correction.'
                );
            }

            $sourceType = $source::class;
            $sourceId = (int) $source->getKey();

            $existing = HistoricalReconciliationItem::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('correction_type', $correctionType)
                ->exists();

            if ($existing) {
                throw new RuntimeException(
                    'A correction item already exists for this source and correction type.'
                );
            }

            $snapshot = [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'source_updated_at' => $source->updated_at?->toISOString(),
                'source' => $snapshot,
            ];

            $encodedSnapshot = json_encode(
                $snapshot,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            );

            $hash = hash('sha256', $encodedSnapshot);

            $item = HistoricalReconciliationItem::create([
                'batch_id' => $lockedBatch->id,
                'correction_reference' => 'HRC-' . strtoupper(Str::random(20)),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'correction_type' => $correctionType,
                'original_reference' => $originalReference,
                'original_amount' => $amount,
                'proposed_amount' => $amount,
                'currency' => 'NGN',
                'status' => 'pending',
                'validation_status' => 'not_checked',
                'proposed_snapshot' => $snapshot,
                'snapshot_hash' => $hash,
                'financial_event_type' => $financialEventType,
                'financial_event_reference' => $financialEventReference,
            ]);

            $lockedBatch->increment('item_count');

            return $item->fresh();
        }, 3);
    }
}
