<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherSaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'voucher_id', 'product_id', 'network',
        'plan_name', 'validity', 'unit_price', 'unit_cost', 'currency',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSale::class, 'sale_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(DataVoucher::class, 'voucher_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DataVoucherProduct::class, 'product_id');
    }
}
