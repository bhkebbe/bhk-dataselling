<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AirtimeToCashTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reference',
        'network',
        'phone_number',
        'airtime_amount',
        'fee',
        'cash_amount',
        'status',
        'provider_id',
        'customer_rate',
        'customer_fee',
        'provider_rate',
        'provider_fee',
        'provider',
        'provider_reference',
        'provider_response',
        'provider_status',
        'received_amount',
        'resolved_at',
        'last_status_checked_at',
        'status_check_attempts',
        'status_history',
        'resolution_note',
        'wallet_transaction_id',
    ];

    protected $casts = [
        'airtime_amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'customer_rate' => 'decimal:4',
        'customer_fee' => 'decimal:2',
        'provider_rate' => 'decimal:4',
        'provider_fee' => 'decimal:2',
        'received_amount' => 'decimal:2',
        'provider_response' => 'array',
        'status_history' => 'array',
        'status_check_attempts' => 'integer',
        'resolved_at' => 'datetime',
        'last_status_checked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function providerRecord(): BelongsTo
    {
        return $this->belongsTo(
            AirtimeToCashProvider::class,
            'provider_id'
        );
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(
            WalletTransaction::class,
            'wallet_transaction_id'
        );
    }

    public function treasurySettlement(): HasOne
    {
        return $this->hasOne(
            TreasuryAirtimeToCashSettlement::class,
            'airtime_to_cash_transaction_id'
        );
    }
}
