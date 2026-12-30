<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EpinSupplierProductMapping extends Model
{
    use HasFactory;

    protected $table = 'epin_supplier_product_mappings';

    protected $fillable = [
        'epin_product_id',
        'provider_id',
        'supplier_product_code',
        'supplier_service_code',
        'supplier_variation_code',
        'supplier_product_name',
        'last_unit_cost',
        'currency',
        'last_price_checked_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'epin_product_id' => 'integer',
            'provider_id' => 'integer',
            'last_unit_cost' => 'decimal:2',
            'last_price_checked_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(EpinProduct::class, 'epin_product_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'provider_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(EpinSupplierPurchase::class, 'mapping_id');
    }
}
