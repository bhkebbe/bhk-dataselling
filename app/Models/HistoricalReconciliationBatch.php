<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HistoricalReconciliationBatch extends Model
{
    protected $fillable = [
        'batch_reference',
        'title',
        'description',
        'correction_category',
        'status',
        'currency',
        'item_count',
        'created_by',
        'submitted_at',
        'completed_at',
        'reconciled_at',
    ];

    protected function casts(): array
    {
        return [
            'item_count' => 'integer',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'reconciled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(HistoricalReconciliationItem::class, 'batch_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(HistoricalReconciliationApproval::class, 'batch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
