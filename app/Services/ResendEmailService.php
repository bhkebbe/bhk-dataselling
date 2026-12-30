<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ResendEmailService
{
    public function send(
        string $recipient,
        string $subject,
        string $html,
        string $text
    ): void {
        $apiKey = config('services.resend.key');
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');

        if (empty($apiKey) || empty($fromAddress)) {
            throw new RuntimeException(
                'Resend API credentials or sender address are not configured.'
            );
        }

        $response = Http::acceptJson()
            ->withToken($apiKey)
            ->timeout(20)
            ->post('https://api.resend.com/emails', [
                'from' => "{$fromName} <{$fromAddress}>",
                'to' => [$recipient],
                'subject' => $subject,
                'html' => $html,
                'text' => $text,
            ]);

        if ($response->failed()) {
            Log::warning('Resend email request failed.', [
                'http_status' => $response->status(),
            ]);

            throw new RuntimeException(
                'Resend rejected the email. HTTP status: '
                . $response->status()
            );
        }

        $emailId = $response->json('id');

        if (!is_string($emailId) || trim($emailId) === '') {
            Log::warning('Resend returned an unexpected success response.', [
                'http_status' => $response->status(),
            ]);

            throw new RuntimeException(
                'Resend did not confirm the email submission.'
            );
        }
    }
}
