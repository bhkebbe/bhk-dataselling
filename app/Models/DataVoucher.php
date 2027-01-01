<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucher extends Model
{
    protected $fillable = [
        'batch_id',
        'product_id',
        'selling_price',
        'pin_encrypted',
        'pin_hash',
        'serial_encrypted',
        'serial_hash',
        'status',
        'reserved_sale_id',
        'reserved_until',
        'sold_sale_id',
        'last_print_requested_at',
        'sold_at',
    ];

    protected $hidden = [
        'pin_encrypted',
        'pin_hash',
        'serial_encrypted',
        'serial_hash',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'pin_encrypted' => 'encrypted',
            'serial_encrypted' => 'encrypted',
            'reserved_until' => 'datetime',
            'last_print_requested_at' => 'datetime',
            'sold_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DataVoucherStockBatch::class, 'batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DataVoucherProduct::class, 'product_id');
    }

    public function reservedSale(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSale::class, 'reserved_sale_id');
    }

    public function soldSale(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSale::class, 'sold_sale_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(DataVoucherSaleItem::class, 'voucher_id');
    }

    public function printJobItems(): HasMany
    {
        return $this->hasMany(DataVoucherPrintJobItem::class, 'voucher_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(DataVoucherComplaint::class, 'voucher_id');
    }
}
