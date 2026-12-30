<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TreasuryBankDeposit extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'deposit_date' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryBankAccount::class,
            'bank_account_id'
        );
    }

    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(
            ChartOfAccount::class,
            'counter_account_id'
        );
    }

    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryBankTransaction::class,
            'bank_transaction_id'
        );
    }

    public function ownerTransaction(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryOwnerTransaction::class,
            'owner_transaction_id'
        );
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(
            JournalEntry::class,
            'journal_entry_id'
        );
    }

    public function investigation(): HasOne
    {
        return $this->hasOne(
            TreasuryBankDepositInvestigation::class,
            "bank_deposit_id"
        );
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
