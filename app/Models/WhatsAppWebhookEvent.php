<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppWebhookEvent extends Model
{
    protected $table = 'whatsapp_webhook_events';

    protected $fillable = [
        'event_key',
        'message_id',
        'event_name',
        'wa_id',
        'status',
        'attempts',
        'payload',
        'last_error',
        'received_at',
        'last_attempt_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'payload' => 'array',
            'received_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
