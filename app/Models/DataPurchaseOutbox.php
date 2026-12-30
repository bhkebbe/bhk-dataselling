<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPurchaseOutbox extends Model
{
    public const STATUS_READY = 'ready';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SUBMISSION_UNKNOWN = 'submission_unknown';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_MANUAL_REVIEW = 'manual_review';

    protected $table = 'data_purchase_outbox';

    protected $fillable = [
        'data_transaction_id',
        'reference',
        'provider',
        'phone_number',
        'network',
        'plan_name',
        'variation_id',
        'network_code',
        'provider_cost',
        'request_payload',
        'status',
        'attempt_count',
        'claimed_at',
        'submission_started_at',
        'submitted_at',
        'last_reconciled_at',
        'next_reconcile_at',
        'completed_at',
        'provider_reference',
        'provider_response',
        'last_error',
    ];

    protected $casts = [
        'provider_cost' => 'decimal:2',
        'request_payload' => 'array',
        'provider_response' => 'array',
        'attempt_count' => 'integer',
        'claimed_at' => 'datetime',
        'submission_started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'last_reconciled_at' => 'datetime',
        'next_reconcile_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function dataTransaction(): BelongsTo
    {
        return $this->belongsTo(
            DataTransaction::class,
            'data_transaction_id'
        );
    }
}
