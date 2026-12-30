<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AirtimeToCashProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'is_enabled',
        'priority',
        'api_base_url',
        'api_key',
        'api_secret',
        'webhook_secret',
        'health_status',
        'last_health_check_at',
        'consecutive_failures',
        'average_response_ms',
        'configuration',
        'timeout_seconds',
        'verify_ssl',
        'webhook_enabled',
        'wallet_balance',
        'balance_currency',
        'balance_status',
        'low_balance_threshold',
        'last_balance_check_at',
        'balance_error',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'priority' => 'integer',
        'api_key' => 'encrypted',
        'api_secret' => 'encrypted',
        'webhook_secret' => 'encrypted',
        'last_health_check_at' => 'datetime',
        'consecutive_failures' => 'integer',
        'average_response_ms' => 'integer',
        'configuration' => 'array',
        'timeout_seconds' => 'integer',
        'verify_ssl' => 'boolean',
        'webhook_enabled' => 'boolean',
        'wallet_balance' => 'decimal:2',
        'low_balance_threshold' => 'decimal:2',
        'last_balance_check_at' => 'datetime',
    ];

    public function networks(): HasMany
    {
        return $this->hasMany(
            AirtimeToCashProviderNetwork::class,
            'provider_id'
        );
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(
            AirtimeToCashTransaction::class,
            'provider_id'
        );
    }

    public function balanceHistories(): HasMany
    {
        return $this->hasMany(
            AirtimeToCashProviderBalanceHistory::class,
            'provider_id'
        )->latest('checked_at');
    }
}
