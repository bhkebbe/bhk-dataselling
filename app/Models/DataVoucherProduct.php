<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherProduct extends Model
{
    protected $fillable = [
        'plan_id',
        'network',
        'network_code',
        'accessvtu_variation_id',
        'accessvtu_provider_cost',
        'plan_name',
        'validity',
        'description',
        'selling_price',
        'currency',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'accessvtu_variation_id' => 'integer',
            'accessvtu_provider_cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DataVoucherPlan::class, 'plan_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(DataVoucherStockBatch::class, 'product_id');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(DataVoucher::class, 'product_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(DataVoucherSaleItem::class, 'product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
