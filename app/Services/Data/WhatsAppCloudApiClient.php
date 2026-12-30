<?php

namespace App\Services\Data;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

class WhatsAppCloudApiClient
{
    /**
     * Validate configuration before any outbound message is claimed.
     */
    public function assertConfigured(): void
    {
        $version = (string) config('whatsapp.api_version');
        $phoneNumberId = (string) config('whatsapp.phone_number_id');
        $accessToken = (string) config('whatsapp.access_token');

        if (!preg_match('/^v[0-9]+\.[0-9]+$/D', $version)) {
            throw new InvalidArgumentException(
                'WhatsApp Graph API version is missing or invalid.'
            );
        }

        if (!preg_match('/^[0-9]{5,30}$/D', $phoneNumberId)) {
            throw new InvalidArgumentException(
                'WhatsApp phone number ID is missing or invalid.'
            );
        }

        if (trim($accessToken) === '') {
            throw new InvalidArgumentException(
                'WhatsApp access token is not configured.'
            );
        }
    }

    /**
     * Submit one text message to Meta.
     *
     * Automatic HTTP retries are intentionally disabled because
     * repeating a request with an unknown outcome can create duplicates.
     */
    public function sendText(string $recipientWaId, string $message): array
    {
        $this->assertConfigured();

        if (!preg_match('/^[1-9][0-9]{5,19}$/D', $recipientWaId)) {
            throw new InvalidArgumentException(
                'WhatsApp recipient ID is missing or invalid.'
            );
        }

        if (
            trim($message) === ''
            || !mb_check_encoding($message, 'UTF-8')
            || mb_strlen($message, 'UTF-8') > 4096
        ) {
            throw new InvalidArgumentException(
                'WhatsApp text message is empty, invalid, or exceeds 4096 characters.'
            );
        }

        $version = (string) config('whatsapp.api_version');
        $phoneNumberId = (string) config('whatsapp.phone_number_id');
        $accessToken = (string) config('whatsapp.access_token');

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($accessToken)
                ->connectTimeout(10)
                ->timeout(30)
                ->post(
                    "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages",
                    [
                        'messaging_product' => 'whatsapp',
                        'recipient_type' => 'individual',
                        'to' => $recipientWaId,
                        'type' => 'text',
                        'text' => [
                            'preview_url' => false,
                            'body' => $message,
                        ],
                    ]
                );
        } catch (ConnectionException) {
            return [
                'outcome' => 'uncertain',
                'error' => 'Network outcome is unknown. Automatic resend blocked.',
            ];
        } catch (Throwable) {
            return [
                'outcome' => 'uncertain',
                'error' => 'Unexpected transport failure. Automatic resend blocked.',
            ];
        }

        if ($response->successful()) {
            $messageId = $response->json('messages.0.id');

            if (
                is_string($messageId)
                && $messageId !== ''
                && strlen($messageId) <= 191
            ) {
                return [
                    'outcome' => 'sent',
                    'provider_message_id' => $messageId,
                ];
            }

            return [
                'outcome' => 'uncertain',
                'error' => 'Meta response did not contain a usable message ID.',
            ];
        }

        $errorCode = $response->json('error.code');

        $safeCode = is_int($errorCode)
            || (is_string($errorCode) && ctype_digit($errorCode))
                ? (string) $errorCode
                : 'unavailable';

        if (
            $response->status() === 429
            && in_array($safeCode, ['130429', '80007'], true)
        ) {
            $retryAfter = $response->header('Retry-After');
            $retrySeconds = null;

            if (is_string($retryAfter) && ctype_digit($retryAfter)) {
                $retrySeconds = max(1, min(3600, (int) $retryAfter));
            }

            return [
                'outcome' => 'retry',
                'retry_after' => $retrySeconds,
                'error' => 'Recognized WhatsApp rate limit (HTTP 429, error code '
                    . $safeCode . ').',
            ];
        }

        if ($response->status() === 408) {
            return [
                'outcome' => 'uncertain',
                'error' => 'Meta request timed out. Delivery outcome is unknown; automatic resend blocked.',
            ];
        }

        if ($response->serverError()) {
            return [
                'outcome' => 'uncertain',
                'error' => 'Meta server error. Automatic resend blocked.',
            ];
        }

        return [
            'outcome' => 'failed',
            'error' => 'Meta rejected the message (HTTP '
                . $response->status() . ', error code ' . $safeCode . ').',
        ];
    }
}
