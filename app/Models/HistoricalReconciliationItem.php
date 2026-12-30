<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HistoricalReconciliationItem extends Model
{
    protected $fillable = [
        'batch_id',
        'correction_reference',
        'source_type',
        'source_id',
        'correction_type',
        'original_reference',
        'original_amount',
        'proposed_amount',
        'currency',
        'status',
        'validation_status',
        'validation_result',
        'proposed_snapshot',
        'snapshot_hash',
        'journal_entry_id',
        'financial_event_type',
        'financial_event_reference',
        'validated_at',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'original_amount' => 'decimal:2',
            'proposed_amount' => 'decimal:2',
            'validation_result' => 'array',
            'proposed_snapshot' => 'array',
            'validated_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(HistoricalReconciliationBatch::class, 'batch_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(HistoricalReconciliationApproval::class, 'item_id');
    }
}
