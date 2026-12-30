<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EpinInventoryBatch extends Model
{
    use HasFactory;

    protected $table = 'epin_inventory_batches';

    protected $fillable = [
        'epin_product_id',
        'supplier_purchase_id',
        'batch_reference',
        'source_format',
        'original_filename',
        'quantity_received',
        'quantity_imported',
        'quantity_rejected',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'epin_product_id' => 'integer',
        'supplier_purchase_id' => 'integer',
        'quantity_received' => 'integer',
        'quantity_imported' => 'integer',
        'quantity_rejected' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(EpinProduct::class, 'epin_product_id');
    }

    public function supplierPurchase(): BelongsTo
    {
        return $this->belongsTo(EpinSupplierPurchase::class, 'supplier_purchase_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(EpinInventory::class, 'batch_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(EpinInventoryMovement::class, 'batch_id');
    }

    public function importErrors(): HasMany
    {
        return $this->hasMany(EpinImportError::class, 'batch_id');
    }
}
