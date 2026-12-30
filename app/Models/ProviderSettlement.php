<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProviderSettlement extends Model
{
    protected $fillable = [
        'settlement_batch_id',
        'provider',
        'provider_reference',
        'payout_date',
        'recipient',
        'currency',
        'gross_amount',
        'transaction_fee',
        'payable_amount',
        'deducted_amount',
        'added_amount',
        'settled_amount',
        'provider_status',
        'row_fingerprint',
        'raw_data',
        'reconciliation_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'payout_date' => 'datetime',
            'gross_amount' => 'decimal:2',
            'transaction_fee' => 'decimal:2',
            'payable_amount' => 'decimal:2',
            'deducted_amount' => 'decimal:2',
            'added_amount' => 'decimal:2',
            'settled_amount' => 'decimal:2',
            'raw_data' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(SettlementBatch::class, 'settlement_batch_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ProviderSettlementMatch::class);
    }

    public function bankTransactions(): BelongsToMany
    {
        return $this->belongsToMany(
            TreasuryBankTransaction::class,
            'provider_settlement_matches',
            'provider_settlement_id',
            'treasury_bank_transaction_id'
        )->withPivot([
            'matched_amount',
            'status',
            'matched_by',
            'matched_at',
            'notes',
        ])->withTimestamps();
    }
}
