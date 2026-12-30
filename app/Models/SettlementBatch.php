<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SettlementBatch extends Model
{
    protected $fillable = [
        'provider',
        'original_filename',
        'file_sha256',
        'currency',
        'period_start',
        'period_end',
        'row_count',
        'gross_total',
        'fees_total',
        'net_total',
        'status',
        'imported_by',
        'imported_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'row_count' => 'integer',
            'gross_total' => 'decimal:2',
            'fees_total' => 'decimal:2',
            'net_total' => 'decimal:2',
            'imported_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(ProviderSettlement::class, 'settlement_batch_id');
    }
}
