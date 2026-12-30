<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherPlan extends Model
{
    protected $fillable = [
        'network',
        'plan_name',
        'validity',
        'description',
        'plan_key',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function supplierCodes(): HasMany
    {
        return $this->hasMany(DataVoucherSupplierPlanCode::class, 'plan_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(DataVoucherProduct::class, 'plan_id');
    }
}
