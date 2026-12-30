<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'submission_token',
        'reference',
        'network',
        'phone_number',
        'plan',
        'plan_validity',
        'amount',
        'provider_cost',
        'commission',
        'platform_profit',
        'provider',
        'provider_reference',
        'status',
        'provider_response',
        'refund_reference',
        'resolved_by',
        'resolved_at',
        'resolution_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'provider_cost' => 'decimal:2',
        'commission' => 'decimal:2',
        'platform_profit' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
