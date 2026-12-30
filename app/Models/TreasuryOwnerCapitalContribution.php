<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreasuryOwnerCapitalContribution extends Model
{
    protected $table = 'treasury_owner_capital_contributions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'contribution_date' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function ownerAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryOwnerAccount::class, 'owner_account_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryBankAccount::class, 'bank_account_id');
    }

    public function apiProvider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'api_provider_id');
    }

    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(TreasuryBankTransaction::class, 'bank_transaction_id');
    }

    public function providerBalanceBeforeSnapshot(): BelongsTo
    {
        return $this->belongsTo(
            ProviderBalanceSnapshot::class,
            'provider_balance_before_snapshot_id'
        );
    }

    public function providerBalanceAfterSnapshot(): BelongsTo
    {
        return $this->belongsTo(
            ProviderBalanceSnapshot::class,
            'provider_balance_after_snapshot_id'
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
