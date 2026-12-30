<?php

namespace App\Services\Data;

use App\Models\WhatsAppOutboundMessage;
use App\Models\WhatsAppWebhookEvent;
use InvalidArgumentException;

class WhatsAppOutboundMessageService
{
    /**
     * Queue a WhatsApp text message for asynchronous delivery.
     *
     * The caller may invoke this inside an existing database transaction
     * so the message is committed together with the conversation update.
     */
    public function queueText(
        string $recipientWaId,
        string $message,
        ?WhatsAppWebhookEvent $webhookEvent = null
    ): WhatsAppOutboundMessage {
        $recipientWaId = trim($recipientWaId);
        $message = trim($message);

        if (!preg_match('/^[0-9]{5,20}$/', $recipientWaId)) {
            throw new InvalidArgumentException(
                'The recipient WhatsApp ID is invalid.'
            );
        }

        if ($message === '' || mb_strlen($message) > 4096) {
            throw new InvalidArgumentException(
                'The WhatsApp text message must contain between 1 and 4096 characters.'
            );
        }

        return WhatsAppOutboundMessage::create([
            'recipient_wa_id' => $recipientWaId,
            'message_type' => 'text',
            'content' => [
                'text' => [
                    'preview_url' => false,
                    'body' => $message,
                ],
            ],
            'webhook_event_id' => $webhookEvent?->id,
            'status' => WhatsAppOutboundMessage::STATUS_PENDING,
            'retry_count' => 0,
            'next_attempt_at' => now(),
        ]);
    }
}
