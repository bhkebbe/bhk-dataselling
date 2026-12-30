<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreasuryServiceTransaction extends Model
{
    protected $fillable = [
        'source_type',
        'source_id',
        'service_reference',
        'service_code',
        'customer_or_agent_type',
        'wallet_transaction_id',
        'service_amount',
        'provider_cost',
        'provider_cost_status',
        'provider_cost_source',
        'provider_cost_journal_id',
        'agent_commission',
        'commission_status',
        'delivery_status',
        'accounting_status',
        'pending_journal_id',
        'success_journal_id',
        'failure_journal_id',
        'reversal_journal_id',
    ];

    protected $casts = [
        'service_amount' => 'decimal:2',
        'provider_cost' => 'decimal:2',
        'agent_commission' => 'decimal:2',
    ];

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }

    public function pendingJournal(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'pending_journal_id');
    }

    public function successJournal(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'success_journal_id');
    }

    public function failureJournal(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'failure_journal_id');
    }

    public function providerCostJournal(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'provider_cost_journal_id');
    }

    public function reversalJournal(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_journal_id');
    }
}
