<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherSupplier extends Model
{
    protected $fillable = [
        'name', 'code', 'contact_person', 'phone', 'email',
        'address', 'notes', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(DataVoucherStockBatch::class, 'supplier_id');
    }

    public function planCodes(): HasMany
    {
        return $this->hasMany(DataVoucherSupplierPlanCode::class, 'supplier_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
