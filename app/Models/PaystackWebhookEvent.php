<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaystackWebhookEvent extends Model
{
    protected $fillable = [
        'event_key',
        'event_name',
        'reference',
        'provider_transaction_id',
        'status',
        'payload',
        'attempts',
        'error_message',
        'received_at',
        'last_attempt_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'received_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
