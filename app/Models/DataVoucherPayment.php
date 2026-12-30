<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherPayment extends Model
{
    protected $fillable = [
        'sale_id', 'reference', 'payment_method', 'amount', 'currency',
        'status', 'bank_account_id', 'transfer_reference',
        'transfer_bank_name', 'transfer_account_name', 'recorded_by',
        'verified_by', 'verified_at', 'verification_notes', 'paid_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(DataVoucherSale::class, 'sale_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryBankAccount::class, 'bank_account_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
