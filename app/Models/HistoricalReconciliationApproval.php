<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricalReconciliationApproval extends Model
{
    protected $fillable = [
        'batch_id',
        'item_id',
        'approver_id',
        'approval_level',
        'decision',
        'comments',
        'approved_snapshot_hash',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'approval_level' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(HistoricalReconciliationBatch::class, 'batch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(HistoricalReconciliationItem::class, 'item_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
