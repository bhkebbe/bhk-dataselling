<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherComplaint extends Model
{
    protected $fillable = [
        'reference', 'sale_id', 'voucher_id', 'customer_user_id',
        'customer_name', 'customer_phone', 'category', 'description',
        'status', 'investigation_notes', 'supplier_response',
        'resolution', 'assigned_to', 'resolved_by', 'resolved_at',
        'evidence',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'evidence' => 'array',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
