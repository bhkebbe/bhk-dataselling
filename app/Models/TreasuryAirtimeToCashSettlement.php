<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreasuryAirtimeToCashSettlement extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function airtimeToCashTransaction(): BelongsTo
    {
        return $this->belongsTo(
            AirtimeToCashTransaction::class,
            'airtime_to_cash_transaction_id'
        );
    }

    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryBankTransaction::class,
            'bank_transaction_id'
        );
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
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
