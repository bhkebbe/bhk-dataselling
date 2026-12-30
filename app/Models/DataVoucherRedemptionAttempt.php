<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherRedemptionAttempt extends Model
{
    protected $fillable = [
        'redemption_id',
        'attempt_number',
        'action',
        'outcome',
        'provider_reference',
        'request_data',
        'response_data',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'request_data' => 'array',
            'response_data' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(DataVoucherRedemption::class, 'redemption_id');
    }
}
