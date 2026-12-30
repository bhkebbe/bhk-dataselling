<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EpinInventory extends Model
{
    use HasFactory;

    protected $table = 'epin_inventory';

    protected $fillable = [
        'epin_product_id',
        'pin',
        'pin_fingerprint',
        'status',
        'epin_transaction_id',
        'batch_id',
        'reserved_by_transaction_id',
        'reserved_at',
        'reserved_until',
        'sold_at',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'pin',
        'pin_fingerprint',
    ];

    protected $casts = [
        'pin' => 'encrypted',
        'sold_at' => 'datetime',
        'reserved_at' => 'datetime',
        'reserved_until' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(EpinProduct::class, 'epin_product_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            EpinTransaction::class,
            'epin_transaction_id'
        );
    }

    public function reservedTransaction(): BelongsTo
    {
        return $this->belongsTo(
            EpinTransaction::class,
            'reserved_by_transaction_id'
        );
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(
            EpinInventoryBatch::class,
            'batch_id'
        );
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }
}
