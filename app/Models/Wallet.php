<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'wallet_number',
        'balance',
        'status',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    /** Wallet owner. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Wallet transactions. */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /** Wallet funding records. */
    public function fundings(): HasMany
    {
        return $this->hasMany(WalletFunding::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasSufficientBalance(float $amount): bool
    {
        return (float) $this->balance >= $amount;
    }
}
