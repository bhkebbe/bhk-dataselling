<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirtimeToCashProviderBalanceHistory extends Model
{
    protected $table = 'airtime_to_cash_provider_balance_histories';

    protected $fillable = [
        'provider_id',
        'balance',
        'currency',
        'status',
        'threshold',
        'response_time_ms',
        'error_message',
        'checked_at',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'threshold' => 'decimal:2',
        'response_time_ms' => 'integer',
        'checked_at' => 'datetime',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(
            AirtimeToCashProvider::class,
            'provider_id'
        );
    }
}
