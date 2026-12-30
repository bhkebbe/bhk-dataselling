<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderSettlementMatch extends Model
{
    protected $fillable = [
        'provider_settlement_id',
        'treasury_bank_transaction_id',
        'matched_amount',
        'status',
        'matched_by',
        'matched_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'matched_amount' => 'decimal:2',
            'matched_at' => 'datetime',
        ];
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(ProviderSettlement::class, 'provider_settlement_id');
    }

    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryBankTransaction::class,
            'treasury_bank_transaction_id'
        );
    }
}
