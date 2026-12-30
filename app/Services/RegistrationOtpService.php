<?php

namespace App\Services;

use App\Models\PendingRegistration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RegistrationOtpService
{
    /**
     * Create or update a pending registration and send an OTP.
     */
    public function createPendingRegistration(array $data): PendingRegistration
    {
        $email = strtolower(trim($data['email']));
        $phone = trim($data['phone']);

        /*
        |--------------------------------------------------------------------------
        | Find Existing Pending Registration
        |--------------------------------------------------------------------------
        |
        | A pending registration can match by email OR phone.
        | This prevents duplicate phone-number insertion errors.
        |
        */

        if (!in_array($data['role'] ?? null, ['customer', 'agent'], true)) {
            throw ValidationException::withMessages([
                'role' => 'The selected registration type is not permitted.',
            ]);
        }

        $emailMatch = PendingRegistration::where('email', $email)->first();
        $phoneMatch = PendingRegistration::where('phone', $phone)->first();

        if (
            ($emailMatch && !$phoneMatch) ||
            (!$emailMatch && $phoneMatch) ||
            ($emailMatch && $phoneMatch && $emailMatch->id !== $phoneMatch->id)
        ) {
            throw ValidationException::withMessages([
                'phone' => 'These registration details conflict with an existing pending registration. Please use the original email and phone combination or contact support.',
            ]);
        }

        $pendingRegistration = $emailMatch;

        /*
        |--------------------------------------------------------------------------
        | Generate Fresh OTP
        |--------------------------------------------------------------------------
        */

        $otp = (string) random_int(100000, 999999);

        $registrationData = [
            'name' => $data['name'],
            'email' => $email,
            'phone' => $phone,
            'role' => $data['role'],
            'password' => $data['password'],
            'otp_hash' => Hash::make($otp),
            'otp_channel' => 'email',
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
            'otp_sent_at' => now(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Update Or Create Pending Registration
        |--------------------------------------------------------------------------
        */

        if ($pendingRegistration) {
            $pendingRegistration->update($registrationData);
        } else {
            $pendingRegistration = PendingRegistration::create(
                $registrationData
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Send OTP Email
        |--------------------------------------------------------------------------
        */

        $this->sendOtpEmail($pendingRegistration, $otp);

        return $pendingRegistration;
    }

    /**
     * Verify an OTP for a pending registration.
     */
    public function verifyOtp(
        PendingRegistration $pendingRegistration,
        string $otp
    ): bool {
        if ($pendingRegistration->otp_expires_at->isPast()) {
            return false;
        }

        if ($pendingRegistration->otp_attempts >= 5) {
            return false;
        }

        $pendingRegistration->increment('otp_attempts');

        return Hash::check(
            $otp,
            $pendingRegistration->otp_hash
        );
    }

    /**
     * Generate a fresh OTP and resend it.
     */
    public function resendOtp(
        PendingRegistration $pendingRegistration
    ): void {
        $otp = (string) random_int(100000, 999999);

        $pendingRegistration->update([
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
            'otp_sent_at' => now(),
        ]);

        $this->sendOtpEmail($pendingRegistration, $otp);
    }

    /**
     * Send registration OTP using Resend HTTPS API.
     */
    private function sendOtpEmail(
        PendingRegistration $pendingRegistration,
        string $otp
    ): void {
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');

        if (empty($fromAddress)) {
            throw new RuntimeException(
                'Registration email sender address is not configured.'
            );
        }

        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

        $html = '
            <div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:25px;color:#333;">
                <h2>Hello ' . htmlspecialchars($pendingRegistration->name, ENT_QUOTES, 'UTF-8') . ',</h2>
                <p>Thank you for registering with BHK DataSelling.</p>
                <p>Your email verification code is:</p>
                <div style="font-size:30px;font-weight:bold;letter-spacing:8px;padding:15px 0;color:#164e9b;">
                    ' . $safeOtp . '
                </div>
                <p>This code will expire in 10 minutes.</p>
                <p>If you did not create this account, you can safely ignore this email.</p>
                <p>Regards,<br>BHK DataSelling</p>
            </div>
        ';

        Mail::html($html, function ($message) use (
            $pendingRegistration,
            $fromAddress,
            $fromName
        ) {
            $message
                ->to($pendingRegistration->email)
                ->from($fromAddress, $fromName ?: 'BHK DataSelling')
                ->subject('Your BHK DataSelling Registration Verification Code');
        });
    }
}
