<?php

namespace App\Console\Commands;

use App\Models\WhatsAppOutboundMessage;
use App\Services\Data\WhatsAppCloudApiClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWhatsAppOutboundMessages extends Command
{
    protected $signature = 'whatsapp:send-outbound-messages
                            {--limit=20}
                            {--max-attempts=5}';

    protected $description = 'Send eligible queued WhatsApp text messages through Meta Cloud API.';

    public function handle(WhatsAppCloudApiClient $client): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $maxAttempts = filter_var(
            $this->option('max-attempts'),
            FILTER_VALIDATE_INT
        );

        if ($limit === false || $limit < 1 || $limit > 100) {
            $this->error('The limit must be between 1 and 100.');
            return self::FAILURE;
        }

        if ($maxAttempts === false || $maxAttempts < 1 || $maxAttempts > 10) {
            $this->error('Max attempts must be between 1 and 10.');
            return self::FAILURE;
        }

        // Validate configuration before selecting or claiming any messages.
        try {
            $client->assertConfigured();
        } catch (Throwable $exception) {
            Log::critical('WhatsApp outbound sender configuration is invalid.', [
                'exception_class' => get_class($exception),
            ]);

            $this->error(
                'WhatsApp sender configuration is invalid. No messages were claimed.'
            );

            return self::FAILURE;
        }

        $ids = WhatsAppOutboundMessage::query()
            ->where('status', WhatsAppOutboundMessage::STATUS_PENDING)
            ->where(function ($query) {
                $query->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', now());
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $sent = 0;
        $failed = 0;
        $uncertain = 0;
        $deferred = 0;

        foreach ($ids as $id) {
            $message = null;
            $requestMayHaveStarted = false;

            try {
                $message = $this->claim((int) $id);

                if (!$message) {
                    continue;
                }

                $eligibilityError = $this->freeFormWindowError($message);

                if ($eligibilityError !== null) {
                    $this->finish(
                        $message->id,
                        WhatsAppOutboundMessage::STATUS_FAILED,
                        $eligibilityError
                    );
                    $failed++;
                    continue;
                }

                if ($message->message_type !== 'text') {
                    $this->finish(
                        $message->id,
                        WhatsAppOutboundMessage::STATUS_FAILED,
                        'Unsupported WhatsApp outbound message type.'
                    );
                    $failed++;
                    continue;
                }

                $body = $message->content['text']['body'] ?? null;

                if (
                    !is_string($body)
                    || trim($body) === ''
                    || !mb_check_encoding($body, 'UTF-8')
                    || mb_strlen($body, 'UTF-8') > 4096
                ) {
                    $this->finish(
                        $message->id,
                        WhatsAppOutboundMessage::STATUS_FAILED,
                        'Queued WhatsApp text content is invalid or exceeds 4096 characters.'
                    );
                    $failed++;
                    continue;
                }

                if (
                    !is_string($message->recipient_wa_id)
                    || !preg_match('/^[1-9][0-9]{5,19}$/D', $message->recipient_wa_id)
                ) {
                    $this->finish(
                        $message->id,
                        WhatsAppOutboundMessage::STATUS_FAILED,
                        'Queued WhatsApp recipient ID is invalid.'
                    );
                    $failed++;
                    continue;
                }

                // From this point, a transport request may reach Meta.
                $requestMayHaveStarted = true;

                $result = $client->sendText(
                    $message->recipient_wa_id,
                    $body
                );

                if ($result['outcome'] === 'sent') {
                    $this->markSent(
                        $message->id,
                        $result['provider_message_id']
                    );
                    $sent++;
                    continue;
                }

                if ($result['outcome'] === 'retry') {
                    $this->scheduleRetry(
                        $message,
                        $result['error'],
                        $result['retry_after'] ?? null,
                        $maxAttempts
                    );

                    if ($message->retry_count >= $maxAttempts) {
                        $failed++;
                    } else {
                        $deferred++;
                    }
                    continue;
                }

                if ($result['outcome'] === 'uncertain') {
                    $this->finish(
                        $message->id,
                        WhatsAppOutboundMessage::STATUS_UNCERTAIN,
                        $result['error']
                    );
                    $uncertain++;
                    continue;
                }

                $this->finish(
                    $message->id,
                    WhatsAppOutboundMessage::STATUS_FAILED,
                    $result['error']
                );
                $failed++;
            } catch (Throwable $exception) {
                Log::error('WhatsApp outbound processing failed.', [
                    'outbound_message_id' => (int) $id,
                    'exception_class' => get_class($exception),
                    'request_may_have_started' => $requestMayHaveStarted,
                ]);

                // Do not alter a row if claiming it failed.
                if ($message instanceof WhatsAppOutboundMessage) {
                    try {
                        $this->finish(
                            $message->id,
                            $requestMayHaveStarted
                                ? WhatsAppOutboundMessage::STATUS_UNCERTAIN
                                : WhatsAppOutboundMessage::STATUS_FAILED,
                            $requestMayHaveStarted
                                ? 'Unexpected sender failure after a request may have started. Manual review required.'
                                : 'Unexpected local sender failure before the request. Manual review required.'
                        );
                    } catch (Throwable $finalizationException) {
                        Log::critical('WhatsApp outbound status finalization failed.', [
                            'outbound_message_id' => (int) $id,
                            'exception_class' => get_class($finalizationException),
                        ]);
                    }
                }

                if ($requestMayHaveStarted) {
                    $uncertain++;
                } else {
                    $failed++;
                }
            }
        }

        $this->info(
            "Sent: {$sent}; failed: {$failed}; uncertain: {$uncertain}; "
            . "deferred: {$deferred}; examined: {$ids->count()}."
        );

        return self::SUCCESS;
    }

    /**
     * Atomically claim a pending message. The network request happens
     * only after this transaction has committed.
     */
    private function claim(int $id): ?WhatsAppOutboundMessage
    {
        return DB::transaction(function () use ($id) {
            $message = WhatsAppOutboundMessage::query()
                ->lockForUpdate()
                ->find($id);

            if (
                !$message
                || $message->status !== WhatsAppOutboundMessage::STATUS_PENDING
                || (
                    $message->next_attempt_at !== null
                    && $message->next_attempt_at->isFuture()
                )
            ) {
                return null;
            }

            $message->update([
                'status' => WhatsAppOutboundMessage::STATUS_PROCESSING,
                'retry_count' => (int) $message->retry_count + 1,
                'last_attempt_at' => now(),
                'next_attempt_at' => null,
            ]);

            return $message->fresh();
        }, 5);
    }

    /**
     * Free-form replies require the original Meta inbound timestamp.
     * Missing or expired timestamps fail closed.
     */
    private function freeFormWindowError(
        WhatsAppOutboundMessage $message
    ): ?string {
        $event = $message->webhookEvent;

        if (!$event || !is_array($event->payload)) {
            return 'Original customer message timestamp is unavailable.';
        }

        $timestamp = $event->payload['customer_message_timestamp'] ?? null;

        if (
            !(is_int($timestamp) || (is_string($timestamp) && ctype_digit($timestamp)))
            || (int) $timestamp <= 0
        ) {
            return 'Original customer message timestamp is invalid or unavailable.';
        }

        if (now()->timestamp >= ((int) $timestamp + 86400)) {
            return 'WhatsApp 24-hour customer-service window has expired.';
        }

        return null;
    }


    private function markSent(int $id, string $providerMessageId): void
    {
        DB::transaction(function () use ($id, $providerMessageId): void {
            $message = WhatsAppOutboundMessage::query()
                ->lockForUpdate()
                ->find($id);

            if (!$message || $message->status !== WhatsAppOutboundMessage::STATUS_PROCESSING) {
                throw new \RuntimeException(
                    'Outbound message could not be finalized as sent.'
                );
            }

            $updated = $message->update([
                'status' => WhatsAppOutboundMessage::STATUS_SENT,
                'provider_message_id' => $providerMessageId,
                'sent_at' => now(),
                'last_error' => null,
            ]);

            $message->refresh();

            if (
                !$updated
                || $message->status !== WhatsAppOutboundMessage::STATUS_SENT
                || $message->provider_message_id !== $providerMessageId
            ) {
                throw new \RuntimeException(
                    'Outbound sent status could not be verified.'
                );
            }
        }, 5);
    }

    private function finish(int $id, string $status, string $error): void
    {
        DB::transaction(function () use ($id, $status, $error): void {
            $message = WhatsAppOutboundMessage::query()
                ->lockForUpdate()
                ->find($id);

            if (
                !$message
                || !in_array(
                    $message->status,
                    [
                        WhatsAppOutboundMessage::STATUS_PROCESSING,
                        WhatsAppOutboundMessage::STATUS_PENDING,
                    ],
                    true
                )
            ) {
                throw new \RuntimeException(
                    'Outbound message could not be finalized.'
                );
            }

            $updated = $message->update([
                'status' => $status,
                'last_error' => $error,
                'next_attempt_at' => null,
            ]);

            $message->refresh();

            if (!$updated || $message->status !== $status) {
                throw new \RuntimeException(
                    'Outbound final status could not be verified.'
                );
            }
        }, 5);
    }

    private function scheduleRetry(
        WhatsAppOutboundMessage $message,
        string $error,
        ?int $retryAfter,
        int $maxAttempts
    ): void {
        DB::transaction(function () use (
            $message,
            $error,
            $retryAfter,
            $maxAttempts
        ): void {
            $current = WhatsAppOutboundMessage::query()
                ->lockForUpdate()
                ->find($message->id);

            if (
                !$current
                || $current->status !== WhatsAppOutboundMessage::STATUS_PROCESSING
            ) {
                throw new \RuntimeException(
                    'Outbound message could not be prepared for retry.'
                );
            }

            $attempt = (int) $current->retry_count;

            if ($attempt >= $maxAttempts) {
                $targetStatus = WhatsAppOutboundMessage::STATUS_FAILED;

                $updated = $current->update([
                    'status' => $targetStatus,
                    'last_error' => 'Automatic retry limit reached. ' . $error,
                    'next_attempt_at' => null,
                ]);
            } else {
                $targetStatus = WhatsAppOutboundMessage::STATUS_PENDING;
                $backoff = min(3600, 30 * (2 ** min(6, max(0, $attempt - 1))));
                $delay = $retryAfter !== null
                    ? max(1, min(3600, $retryAfter))
                    : $backoff;

                $updated = $current->update([
                    'status' => $targetStatus,
                    'last_error' => $error,
                    'next_attempt_at' => now()->addSeconds($delay),
                ]);
            }

            $current->refresh();

            if (!$updated || $current->status !== $targetStatus) {
                throw new \RuntimeException(
                    'Outbound retry status could not be verified.'
                );
            }

            if (
                $targetStatus === WhatsAppOutboundMessage::STATUS_PENDING
                && $current->next_attempt_at === null
            ) {
                throw new \RuntimeException(
                    'Outbound retry schedule could not be verified.'
                );
            }
        }, 5);
    }
}
