<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppOutboundMessage extends Model
{
    protected $table = 'whatsapp_outbound_messages';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SENT = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_READ = 'read';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNCERTAIN = 'uncertain';

    protected $fillable = [
        'recipient_wa_id',
        'message_type',
        'content',
        'webhook_event_id',
        'status',
        'retry_count',
        'provider_message_id',
        'last_error',
        'next_attempt_at',
        'last_attempt_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'retry_count' => 'integer',
            'next_attempt_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function webhookEvent(): BelongsTo
    {
        return $this->belongsTo(
            WhatsAppWebhookEvent::class,
            'webhook_event_id'
        );
    }
}
