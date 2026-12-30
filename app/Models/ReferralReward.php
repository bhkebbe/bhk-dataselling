<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_id',
        'referred_user_id',
        'transaction_reference',
        'category',
        'transaction_amount',
        'reward_rate',
        'reward_amount',
        'wallet_transaction_id',
        'reference',
        'status',
        'description',
    ];

    protected $casts = [
        'transaction_amount' => 'decimal:2',
        'reward_rate' => 'decimal:2',
        'reward_amount' => 'decimal:2',
    ];

    /**
     * The user who receives the referral reward.
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /**
     * The customer who was referred.
     */
    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    /**
     * The wallet transaction created for the reward.
     */
    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(
            WalletTransaction::class,
            'wallet_transaction_id'
        );
    }
}