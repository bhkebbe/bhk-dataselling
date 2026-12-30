<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TreasuryOwnerTransaction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function ownerAccount(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryOwnerAccount::class,
            'owner_account_id'
        );
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryBankAccount::class,
            'bank_account_id'
        );
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(
            JournalEntry::class,
            'journal_entry_id'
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

    public function bankDeposit(): HasOne
    {
        return $this->hasOne(
            TreasuryBankDeposit::class,
            'owner_transaction_id'
        );
    }
}
