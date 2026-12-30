<?php

namespace App\Services\Data;

use App\Models\WhatsAppConversation;
use App\Models\WhatsAppOutboundMessage;
use App\Models\WhatsAppWebhookEvent;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WhatsAppWebhookProcessor
{
    public function __construct(
        private readonly WhatsAppVoucherConversationService $conversationService,
        private readonly WhatsAppOutboundMessageService $outboundService
    ) {
    }

    /**
     * Process one persisted inbound WhatsApp event.
     *
     * Conversation changes, outbound queue insertion and event completion
     * are committed together in one outer database transaction.
     */
    public function process(int $eventId): bool
    {
        return DB::transaction(function () use ($eventId) {
            $event = WhatsAppWebhookEvent::query()
                ->lockForUpdate()
                ->find($eventId);

            if (!$event) {
                return false;
            }

            if ($event->status === 'processed') {
                return true;
            }

            if ($event->event_name === 'message.status') {
                $event->update([
                    'status' => 'processing',
                    'last_attempt_at' => now(),
                    'attempts' => $event->attempts + 1,
                    'last_error' => null,
                ]);

                return $this->processDeliveryStatus($event);
            }

            if ($event->event_name !== 'message.received') {
                $event->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'last_attempt_at' => now(),
                    'attempts' => $event->attempts + 1,
                    'last_error' => null,
                ]);

                return true;
            }

            if (!$event->wa_id) {
                throw new RuntimeException(
                    'The incoming WhatsApp event has no sender ID.'
                );
            }

            $event->update([
                'status' => 'processing',
                'attempts' => $event->attempts + 1,
                'last_attempt_at' => now(),
                'last_error' => null,
            ]);

            $payload = is_array($event->payload)
                ? $event->payload
                : [];

            $messageType = $payload['message_type'] ?? 'unknown';

            if ($messageType !== 'text') {
                $this->queueReply(
                    $event,
                    'Please send your Data PIN as a text message.'
                );

                return $this->complete($event, $payload);
            }

            $conversation = WhatsAppConversation::query()
                ->where('wa_id', $event->wa_id)
                ->lockForUpdate()
                ->first();

            $hasActiveConversation = $conversation
                && $conversation->expires_at
                && $conversation->expires_at->isFuture();

            if (!$hasActiveConversation) {
                return $this->processNewPin($event, $payload);
            }

            return match ($conversation->state) {
                'awaiting_recipient' => $this->processRecipient(
                    $event,
                    $payload
                ),
                'awaiting_confirmation' => $this->processConfirmation(
                    $event,
                    $payload
                ),
                default => $this->handleUnsupportedState($event, $payload),
            };
        }, 5);
    }

    /**
     * Apply a Meta delivery-status notification to its outbound message.
     *
     * An unmatched message ID remains retryable because the outbound API
     * response may not yet have been committed by the sender.
     */
    private function processDeliveryStatus(
        WhatsAppWebhookEvent $event
    ): bool {
        $payload = is_array($event->payload) ? $event->payload : [];

        $messageId = $payload['message_id'] ?? null;
        $incomingStatus = $payload['status'] ?? null;

        if (
            !is_string($messageId)
            || $messageId === ''
            || !is_string($incomingStatus)
        ) {
            $event->update([
                'status' => 'processed',
                'processed_at' => now(),
                'last_error' => null,
            ]);

            return true;
        }

        $allowedStatuses = [
            'sent',
            'delivered',
            'read',
            'failed',
        ];

        if (!in_array($incomingStatus, $allowedStatuses, true)) {
            $event->update([
                'status' => 'processed',
                'processed_at' => now(),
                'last_error' => null,
            ]);

            return true;
        }

        $outbound = WhatsAppOutboundMessage::query()
            ->where('provider_message_id', $messageId)
            ->lockForUpdate()
            ->first();

        if (!$outbound) {
            $event->update([
                'status' => 'received',
                'last_error' => 'Waiting for the matching outbound message record.',
            ]);

            return false;
        }

        $currentStatus = $outbound->status;

        $rank = [
            'pending' => 0,
            'processing' => 0,
            'uncertain' => 0,
            'sent' => 1,
            'delivered' => 2,
            'read' => 3,
        ];

        $shouldUpdate = false;

        if ($incomingStatus === 'failed') {
            // A confirmed delivery or read receipt is stronger evidence
            // than a delayed failure notification.
            $shouldUpdate = !in_array(
                $currentStatus,
                ['delivered', 'read'],
                true
            );
        } elseif ($currentStatus === 'failed') {
            // Do not let a delayed "sent" event undo a failure.
            // A later delivery/read receipt is authoritative.
            $shouldUpdate = in_array(
                $incomingStatus,
                ['delivered', 'read'],
                true
            );
        } else {
            $shouldUpdate = ($rank[$incomingStatus] ?? 0)
                > ($rank[$currentStatus] ?? 0);
        }

        if ($shouldUpdate) {
            $failureMessage = 'Meta reported that the WhatsApp message failed.';

            if ($incomingStatus === 'failed') {
                $diagnostics = [];
                $errors = $payload['errors'] ?? [];

                if (is_array($errors)) {
                    foreach (array_slice($errors, 0, 3) as $error) {
                        if (!is_array($error)) {
                            continue;
                        }

                        foreach (['code', 'title', 'message', 'details', 'fbtrace_id'] as $field) {
                            $item = $error[$field] ?? null;

                            if (is_string($item) || is_numeric($item)) {
                                $item = trim((string) $item);

                                if ($item !== '') {
                                    $diagnostics[] = $field . '=' . substr($item, 0, 250);
                                }
                            }
                        }
                    }
                }

                if ($diagnostics !== []) {
                    $failureMessage .= ' ' . implode(' | ', $diagnostics);
                }

                $failureMessage = substr($failureMessage, 0, 1500);
            }

            $updates = [
                'status' => $incomingStatus,
                'last_error' => $incomingStatus === 'failed'
                    ? $failureMessage
                    : null,
            ];

            if (in_array(
                $incomingStatus,
                ['sent', 'delivered', 'read'],
                true
            ) && !$outbound->sent_at) {
                $updates['sent_at'] = now();
            }

            $outbound->update($updates);
        }

        $event->update([
            'status' => 'processed',
            'processed_at' => now(),
            'last_error' => null,
        ]);

        return true;
    }

    private function processNewPin(
        WhatsAppWebhookEvent $event,
        array $payload
    ): bool {
        $pinHash = $payload['text_hash'] ?? null;

        if (
            !is_string($pinHash)
            || !preg_match('/^[a-f0-9]{64}$/i', $pinHash)
        ) {
            $this->queueReply(
                $event,
                'Please send a valid Data PIN as a text message.'
            );

            return $this->complete($event, $payload);
        }

        try {
            $redemption = $this->conversationService->startWithPinHash(
                $pinHash,
                $event->wa_id,
                $payload['normalized_phone'] ?? null
            );
        } catch (RuntimeException) {
            $this->queueReply(
                $event,
                'We could not start this voucher redemption. Please check your PIN and try again, or contact support.'
            );

            return $this->complete($event, $payload);
        }

        $this->queueReply(
            $event,
            'Your Data PIN has been accepted for processing. Please reply with the Nigerian phone number that should receive the data.'
        );

        return $this->complete($event, $payload);
    }

    private function processRecipient(
        WhatsAppWebhookEvent $event,
        array $payload
    ): bool {
        $recipientPhone = $payload['normalized_phone'] ?? null;

        if (!is_string($recipientPhone) || $recipientPhone === '') {
            $this->queueReply(
                $event,
                'Please enter a valid Nigerian phone number, including the network recipient number.'
            );

            return $this->complete($event, $payload);
        }

        try {
            $redemption = $this->conversationService->setRecipient(
                $event->wa_id,
                $recipientPhone
            );
        } catch (RuntimeException) {
            $this->queueReply(
                $event,
                'We could not accept that recipient number. Please enter a valid Nigerian phone number again.'
            );

            return $this->complete($event, $payload);
        }

        $this->queueReply(
            $event,
            "Please confirm your data purchase:\n"
            . "Recipient: {$redemption->recipient_phone}\n"
            . "Reply YES to confirm or NO to enter another number."
        );

        return $this->complete($event, $payload);
    }

    private function processConfirmation(
        WhatsAppWebhookEvent $event,
        array $payload
    ): bool {
        $command = $payload['confirmation_command'] ?? null;

        if (!in_array($command, ['YES', 'NO'], true)) {
            $this->queueReply(
                $event,
                'Please reply YES to confirm the recipient number or NO to change it.'
            );

            return $this->complete($event, $payload);
        }

        try {
            $redemption = $this->conversationService->confirm(
                $event->wa_id,
                $command === 'YES'
            );
        } catch (RuntimeException) {
            $this->queueReply(
                $event,
                'We could not complete that confirmation. Please send your current instruction again or contact support.'
            );

            return $this->complete($event, $payload);
        }

        if ($command === 'NO') {
            $reply = 'No problem. Please enter the correct Nigerian recipient phone number.';
        } else {
            $reply = 'Your voucher redemption has been confirmed and queued for processing. We will notify you when the delivery status is available.';
        }

        $this->queueReply($event, $reply);

        return $this->complete($event, $payload);
    }

    private function handleUnsupportedState(
        WhatsAppWebhookEvent $event,
        array $payload
    ): bool {
        $this->queueReply(
            $event,
            'There is no active voucher step to continue. Please send your Data PIN to start a new redemption.'
        );

        return $this->complete($event, $payload);
    }

    private function queueReply(
        WhatsAppWebhookEvent $event,
        string $message
    ): WhatsAppOutboundMessage {
        return $this->outboundService->queueText(
            $event->wa_id,
            $message,
            $event
        );
    }

    private function complete(
        WhatsAppWebhookEvent $event,
        array $payload
    ): bool {
        // Never retain even the keyed PIN hash after processing.
        unset($payload['text_hash']);

        $event->update([
            'status' => 'processed',
            'payload' => $payload,
            'processed_at' => now(),
            'last_error' => null,
        ]);

        return true;
    }
}
