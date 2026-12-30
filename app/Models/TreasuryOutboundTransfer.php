<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreasuryOutboundTransfer extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_AWAITING_CONFIRMATION = 'awaiting_confirmation';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNCERTAIN = 'uncertain';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RECONCILED = 'reconciled';

    public const METHOD_MANUAL = 'manual';
    public const METHOD_PAYSTACK = 'paystack';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'beneficiary_snapshot' => 'encrypted',
            'amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'transfer_date' => 'datetime',
            'approved_at' => 'datetime',
            'initiated_at' => 'datetime',
            'verified_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function sourceBankAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryBankAccount::class, 'source_bank_account_id');
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(TreasuryTransferBeneficiary::class, 'beneficiary_id');
    }

    public function counterpartChartAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'counterpart_chart_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(TreasuryBankTransaction::class, 'bank_transaction_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TreasuryOutboundTransferEvent::class, 'outbound_transfer_id')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }
}
