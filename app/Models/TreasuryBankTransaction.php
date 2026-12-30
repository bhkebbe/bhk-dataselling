<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TreasuryBankTransaction extends Model
{
    protected $guarded = [];

    protected $casts = [
        'transaction_date' => 'datetime',
        'amount' => 'decimal:2',
        'statement_balance' => 'decimal:2',
        'matched_at' => 'datetime',
    ];

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryBankAccount::class, 'bank_account_id');
    }

    public function matchedJournalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'matched_journal_entry_id');
    }

    public function airtimeToCashSettlement(): HasOne
    {
        return $this->hasOne(
            TreasuryAirtimeToCashSettlement::class,
            'bank_transaction_id'
        );
    }

    public function bankDeposit(): HasOne
    {
        return $this->hasOne(
            TreasuryBankDeposit::class,
            'bank_transaction_id'
        );
    }

    public function providerSettlementMatches(): HasMany
    {
        return $this->hasMany(
            ProviderSettlementMatch::class,
            'treasury_bank_transaction_id'
        );
    }

    public function providerSettlements(): BelongsToMany
    {
        return $this->belongsToMany(
            ProviderSettlement::class,
            'provider_settlement_matches',
            'treasury_bank_transaction_id',
            'provider_settlement_id'
        )->withPivot([
            'matched_amount',
            'status',
            'matched_by',
            'matched_at',
            'notes',
        ])->withTimestamps();
    }
}
