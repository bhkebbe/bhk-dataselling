<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherStockBatch extends Model
{
    protected $fillable = [
        'supplier_id', 'product_id', 'batch_reference',
        'supplier_batch_reference', 'source_format', 'original_filename',
        'unit_cost', 'currency', 'quantity_received', 'quantity_imported',
        'quantity_rejected', 'status', 'notes', 'metadata',
        'received_by', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:2',
            'quantity_received' => 'integer',
            'quantity_imported' => 'integer',
            'quantity_rejected' => 'integer',
            'metadata' => 'array',
            'received_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSupplier::class, 'supplier_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DataVoucherProduct::class, 'product_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(DataVoucher::class, 'batch_id');
    }

    public function importErrors(): HasMany
    {
        return $this->hasMany(DataVoucherImportError::class, 'batch_id');
    }
}
