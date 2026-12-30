<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherRedemption extends Model
{
    protected $fillable = [
        'sale_id',
        'sale_item_id',
        'voucher_id',
        'product_id',
        'reference',
        'sender_wa_id',
        'sender_phone',
        'recipient_phone',
        'network',
        'plan_name',
        'validity',
        'provider_variation_id',
        'selling_price',
        'provider_cost',
        'currency',
        'status',
        'provider_reference',
        'provider_outcome',
        'provider_response',
        'last_error',
        'submitted_at',
        'last_checked_at',
        'delivered_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'provider_variation_id' => 'integer',
            'selling_price' => 'decimal:2',
            'provider_cost' => 'decimal:2',
            'provider_response' => 'array',
            'submitted_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSale::class, 'sale_id');
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSaleItem::class, 'sale_item_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(DataVoucher::class, 'voucher_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DataVoucherProduct::class, 'product_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(DataVoucherRedemptionAttempt::class, 'redemption_id');
    }
}
