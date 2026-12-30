<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppWebhookEvent;
use App\Services\Data\DataVoucherPinService;
use App\Services\Data\NigerianPhoneNumber;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $expectedToken = (string) config('whatsapp.verify_token');

        if (
            $mode !== 'subscribe'
            || $expectedToken === ''
            || !is_string($token)
            || !hash_equals($expectedToken, $token)
            || !is_string($challenge)
        ) {
            return response('Forbidden', 403);
        }

        return response($challenge, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function receive(
        Request $request,
        DataVoucherPinService $pinService,
        NigerianPhoneNumber $phoneNumber
    ): Response {
        $appSecret = (string) config('whatsapp.app_secret');
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Hub-Signature-256', '');

        if (
            $appSecret === ''
            || $rawBody === ''
            || !preg_match('/^sha256=[a-f0-9]{64}$/i', $signature)
        ) {
            return response('Unauthorized', 401);
        }

        $expectedSignature = 'sha256=' . hash_hmac(
            'sha256',
            $rawBody,
            $appSecret
        );

        if (!hash_equals($expectedSignature, strtolower($signature))) {
            return response('Unauthorized', 401);
        }

        try {
            $body = json_decode(
                $rawBody,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            return response('Invalid JSON', 400);
        }

        if (
            !is_array($body)
            || ($body['object'] ?? null) !== 'whatsapp_business_account'
            || !isset($body['entry'])
            || !is_array($body['entry'])
        ) {
            return response('Invalid webhook payload', 400);
        }

        try {
            foreach ($body['entry'] as $entry) {
                foreach (($entry['changes'] ?? []) as $change) {
                    if (!is_array($change)) {
                        continue;
                    }

                    $value = $change['value'] ?? [];

                    if (!is_array($value)) {
                        continue;
                    }

                    // Accept events only for this application's configured
                    // WhatsApp business phone number.
                    $expectedPhoneNumberId = (string) config(
                        'whatsapp.phone_number_id'
                    );

                    $receivedPhoneNumberId = $value['metadata']['phone_number_id']
                        ?? null;

                    if (
                        $expectedPhoneNumberId === ''
                        || !preg_match('/^[0-9]{5,30}$/D', $expectedPhoneNumberId)
                        || !is_string($receivedPhoneNumberId)
                        || !hash_equals(
                            $expectedPhoneNumberId,
                            $receivedPhoneNumberId
                        )
                    ) {
                        continue;
                    }

                    foreach (($value['messages'] ?? []) as $message) {
                        if (!is_array($message)) {
                            continue;
                        }

                        $this->storeIncomingMessage(
                            $message,
                            $pinService,
                            $phoneNumber
                        );
                    }

                    foreach (($value['statuses'] ?? []) as $status) {
                        if (!is_array($status)) {
                            continue;
                        }

                        $this->storeStatus($status);
                    }
                }
            }
        } catch (Throwable $exception) {
            // Never log the request body, message text, PIN or access credentials.
            Log::error('WhatsApp webhook event persistence failed.', [
                'exception' => get_class($exception),
            ]);

            return response('Temporary processing failure', 500);
        }

        return response('EVENT_RECEIVED', 200);
    }

    private function storeIncomingMessage(
        array $message,
        DataVoucherPinService $pinService,
        NigerianPhoneNumber $phoneNumber
    ): void {
        $messageId = $message['id'] ?? null;
        $waId = $message['from'] ?? null;
        $messageType = $message['type'] ?? 'unknown';

        if (
            !is_string($messageId)
            || $messageId === ''
            || strlen($messageId) > 191
            || !is_string($waId)
            || $waId === ''
            || strlen($waId) > 64
        ) {
            return;
        }

        $payload = [
            'message_type' => is_string($messageType)
                ? substr($messageType, 0, 40)
                : 'unknown',
        ];

        // Preserve Meta's original customer-message timestamp for
        // WhatsApp's 24-hour customer-service window enforcement.
        $metaTimestamp = $message['timestamp'] ?? null;

        if (
            (is_string($metaTimestamp) || is_int($metaTimestamp))
            && preg_match('/^[0-9]{1,12}$/D', (string) $metaTimestamp)
        ) {
            $timestampValue = filter_var(
                (string) $metaTimestamp,
                FILTER_VALIDATE_INT
            );

            if ($timestampValue !== false && $timestampValue > 0) {
                $payload['customer_message_timestamp'] = $timestampValue;
            }
        }

        if (
            $messageType === 'text'
            && isset($message['text']['body'])
            && is_string($message['text']['body'])
        ) {
            $text = $message['text']['body'];

            if (trim($text) !== '' && strlen($text) <= 500) {
                // Store only a keyed hash, never the original message or PIN.
                $payload['text_hash'] = $pinService->hash($text);

                $command = strtoupper(trim($text));

                if (in_array($command, ['YES', 'NO'], true)) {
                    $payload['confirmation_command'] = $command;
                }

                try {
                    $payload['normalized_phone'] = $phoneNumber->normalize($text);
                } catch (Throwable) {
                    // Not a valid Nigerian recipient number.
                }
            }
        }

        $this->persistEvent(
            'message:' . hash('sha256', $messageId),
            $messageId,
            'message.received',
            $waId,
            $payload
        );
    }

    private function storeStatus(array $status): void
    {
        $messageId = $status['id'] ?? null;
        $statusName = $status['status'] ?? null;
        $recipient = $status['recipient_id'] ?? null;
        $timestamp = $status['timestamp'] ?? null;

        if (
            !is_string($messageId)
            || $messageId === ''
            || !is_string($statusName)
            || $statusName === ''
        ) {
            return;
        }

        $metadata = [
            'message_id' => $messageId,
            'status' => substr($statusName, 0, 30),
            'recipient_id' => is_string($recipient)
                ? substr($recipient, 0, 64)
                : null,
            'timestamp' => is_scalar($timestamp)
                ? (string) $timestamp
                : null,
        ];

        // Preserve only bounded Meta failure diagnostics; never store the raw status payload.
        $rawErrors = $status['errors'] ?? [];
        $safeErrors = [];

        if (is_array($rawErrors)) {
            foreach (array_slice($rawErrors, 0, 3) as $error) {
                if (!is_array($error)) {
                    continue;
                }

                $safeError = [];

                foreach (['code', 'title', 'message', 'fbtrace_id'] as $field) {
                    $item = $error[$field] ?? null;

                    if (is_string($item) || is_numeric($item)) {
                        $safeError[$field] = substr(trim((string) $item), 0, 250);
                    }
                }

                $details = $error['error_data']['details'] ?? null;

                if (is_string($details)) {
                    $safeError['details'] = substr(trim($details), 0, 500);
                }

                if ($safeError !== []) {
                    $safeErrors[] = $safeError;
                }
            }
        }

        if ($safeErrors !== []) {
            $metadata['errors'] = $safeErrors;
        }

        $eventKey = 'status:' . hash('sha256', json_encode($metadata));

        $this->persistEvent(
            $eventKey,
            null,
            'message.status',
            $metadata['recipient_id'],
            $metadata
        );
    }

    private function persistEvent(
        string $eventKey,
        ?string $messageId,
        string $eventName,
        ?string $waId,
        array $payload
    ): void {
        try {
            WhatsAppWebhookEvent::query()->create([
                'event_key' => $eventKey,
                'message_id' => $messageId,
                'event_name' => $eventName,
                'wa_id' => $waId,
                'status' => 'received',
                'attempts' => 0,
                'payload' => $payload,
                'received_at' => now(),
            ]);
        } catch (QueryException $exception) {
            // A duplicate event or message is an expected Meta retry.
            // Re-throw all other database failures.
            $sqlState = $exception->errorInfo[0] ?? null;
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($driverCode === 1062) {
                return;
            }

            throw $exception;
        }
    }
}
