<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DataVoucherSale extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'walk_in_customer_name',
        'walk_in_customer_phone', 'subtotal', 'discount_amount',
        'total_amount', 'currency', 'status', 'payment_status',
        'notes', 'sold_by', 'paid_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DataVoucherSaleItem::class, 'sale_id');
    }

    public function vouchers(): BelongsToMany
    {
        return $this->belongsToMany(
            DataVoucher::class,
            'data_voucher_sale_items',
            'sale_id',
            'voucher_id'
        )->withPivot([
            'product_id', 'network', 'plan_name',
            'validity', 'unit_price', 'unit_cost', 'currency',
        ])->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DataVoucherPayment::class, 'sale_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(DataVoucherComplaint::class, 'sale_id');
    }
}
