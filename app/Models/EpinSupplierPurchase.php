<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EpinSupplierPurchase extends Model
{
    use HasFactory;

    protected $table = 'epin_supplier_purchases';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_UNKNOWN = 'unknown';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'reference',
        'provider_id',
        'epin_product_id',
        'mapping_id',
        'request_id',
        'provider_reference',
        'quantity_requested',
        'quantity_received',
        'unit_cost',
        'total_cost',
        'currency',
        'failure_reason',
        'reconciliation_attempts',
        'last_reconciled_at',
        'requested_by',
        'confirmed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'provider_id' => 'integer',
            'epin_product_id' => 'integer',
            'mapping_id' => 'integer',
            'quantity_requested' => 'integer',
            'quantity_received' => 'integer',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'provider_response' => 'array',
            'reconciliation_attempts' => 'integer',
            'last_reconciled_at' => 'datetime',
            'requested_by' => 'integer',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'provider_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(EpinProduct::class, 'epin_product_id');
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(EpinSupplierProductMapping::class, 'mapping_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function inventoryBatch(): HasOne
    {
        return $this->hasOne(EpinInventoryBatch::class, 'supplier_purchase_id');
    }
}
