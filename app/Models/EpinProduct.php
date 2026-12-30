<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EpinProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'epin_exam_type_id',
        'epin_product_type_id',
        'exam_type',
        'name',
        'sku',
        'unit_price',
        'is_active',
    ];

    protected $casts = [
        'epin_exam_type_id' => 'integer',
        'epin_product_type_id' => 'integer',
        'unit_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function examType(): BelongsTo
    {
        return $this->belongsTo(EpinExamType::class, 'epin_exam_type_id');
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(EpinProductType::class, 'epin_product_type_id');
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(EpinInventory::class, 'epin_product_id');
    }

    public function supplierMappings(): HasMany
    {
        return $this->hasMany(EpinSupplierProductMapping::class, 'epin_product_id');
    }

    public function supplierPurchases(): HasMany
    {
        return $this->hasMany(EpinSupplierPurchase::class, 'epin_product_id');
    }

    public function isActive(): bool
    {
        return $this->is_active === true;
    }
}
