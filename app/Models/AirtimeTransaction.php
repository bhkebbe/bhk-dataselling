<?php

namespace App\Models;


use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirtimeTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'submission_token',
        'reference',
        'network',
        'phone_number',
        'amount',
        'discount_rate',
        'discount_amount',
        'charged_amount',
        'commission',
        'platform_profit',
        'status',
        'provider',
        'provider_reference',
        'provider_response',
	'resolved_by',
'resolved_at',
'resolution_note',
'refund_reference',
	
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'charged_amount' => 'decimal:2',
        'commission' => 'decimal:2',
        'platform_profit' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];

    /**
     * User who made the airtime purchase.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

public function resolvedBy(): BelongsTo
{
    return $this->belongsTo(User::class, 'resolved_by');
}

    /**
     * Archived provider status-check attempts.
     */
    public function statusChecks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(
            AirtimeProviderStatusCheck::class,
            'airtime_transaction_id'
        )->orderByDesc('checked_at');
    }


}