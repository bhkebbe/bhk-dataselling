<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EpinInventoryMovement extends Model
{
    use HasFactory;

    protected $table = 'epin_inventory_movements';

    protected $fillable = [
        'inventory_id',
        'batch_id',
        'epin_transaction_id',
        'actor_id',
        'movement_type',
        'previous_status',
        'new_status',
        'metadata',
    ];

    protected $casts = [
        'inventory_id' => 'integer',
        'batch_id' => 'integer',
        'epin_transaction_id' => 'integer',
        'actor_id' => 'integer',
        'metadata' => 'array',
    ];

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(EpinInventory::class, 'inventory_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(EpinInventoryBatch::class, 'batch_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            EpinTransaction::class,
            'epin_transaction_id'
        );
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
