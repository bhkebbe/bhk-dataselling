<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderBalanceSnapshot extends Model
{
    protected $table = 'provider_balance_snapshots';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'wallet_balance' => 'decimal:2',
            'bonus_balance' => 'decimal:2',
            'is_opening_snapshot' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    public function apiProvider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'api_provider_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
