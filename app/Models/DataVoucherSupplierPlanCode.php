<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherSupplierPlanCode extends Model
{
    protected $fillable = [
        'supplier_id',
        'plan_id',
        'supplier_code',
        'is_active',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSupplier::class, 'supplier_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DataVoucherPlan::class, 'plan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
