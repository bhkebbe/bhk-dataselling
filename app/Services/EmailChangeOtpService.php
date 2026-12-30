<?php

namespace App\Services;

use App\Models\EmailChangeVerification;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class EmailChangeOtpService
{
    public function __construct(
        private readonly ResendEmailService $emailService
    ) {
    }

    public function requestChange(User $user, string $newEmail): void
    {
        $newEmail = strtolower(trim($newEmail));

        $request = DB::transaction(function () use ($user, $newEmail) {
            // Serialize all email-change requests for this user,
            // including the first request when no verification row exists.
            $lockedUser = User::whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($newEmail === strtolower($lockedUser->email)) {
                throw ValidationException::withMessages([
                    'email' => 'The new email address is already your current email.',
                ]);
            }

            if (
                User::where('email', $newEmail)
                    ->where('id', '!=', $lockedUser->getKey())
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' => 'This email address is already registered.',
                ]);
            }

            $verification = EmailChangeVerification::where(
                'user_id',
                $lockedUser->getKey()
            )->lockForUpdate()->first();

            if (
                $verification &&
                !$verification->verified_at &&
                $verification->sent_at->gt(now()->subSeconds(60))
            ) {
                throw ValidationException::withMessages([
                    'email' => 'Please wait before requesting another verification code.',
                ]);
            }

            $otp = (string) random_int(100000, 999999);
            $otpHash = Hash::make($otp);

            EmailChangeVerification::updateOrCreate(
                ['user_id' => $lockedUser->getKey()],
                [
                    'current_email' => $lockedUser->email,
                    'new_email' => $newEmail,
                    'otp_hash' => $otpHash,
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes(10),
                    'sent_at' => now(),
                    'verified_at' => null,
                ]
            );

            return [
                'otp' => $otp,
                'otp_hash' => $otpHash,
                'new_email' => $newEmail,
                'user_name' => $lockedUser->name,
            ];
        });

        $safeName = htmlspecialchars(
            $request['user_name'],
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $safeOtp = htmlspecialchars(
            $request['otp'],
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $html = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:30px auto;padding:30px;color:#172554;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px'>
                <h2 style='color:#142b55'>Verify your new email address</h2>
                <p>Hello {$safeName},</p>
                <p>We received a request to change your BHK DataSelling account email address.</p>
                <p>Your verification code is:</p>
                <div style='font-size:30px;font-weight:bold;letter-spacing:8px;padding:15px 0;color:#164e9b'>
                    {$safeOtp}
                </div>
                <p>This code expires in 10 minutes.</p>
                <p>If you did not request this change, ignore this email. Your existing email address remains unchanged.</p>
                <p>Regards,<br>BHK DataSelling</p>
            </div>
        ";

        $text = "Hello {$request['user_name']},\n\n"
            . "Your BHK DataSelling email-change verification code is: {$request['otp']}\n\n"
            . "This code expires in 10 minutes.\n"
            . "Your existing email remains unchanged until verification succeeds.\n\n"
            . "Regards,\nBHK DataSelling";

        try {
            $this->emailService->send(
                $request['new_email'],
                'Verify your new BHK DataSelling email address',
                $html,
                $text
            );
        } catch (\Throwable $exception) {
            // Invalidate only the exact OTP whose email send failed.
            // A newer request must never be invalidated by this failure.
            EmailChangeVerification::where(
                'user_id',
                $user->getKey()
            )->where(
                'otp_hash',
                $request['otp_hash']
            )->update([
                'otp_hash' => Hash::make((string) random_int(100000, 999999)),
                'expires_at' => now(),
                'sent_at' => now()->subSeconds(61),
            ]);

            throw new RuntimeException(
                'Unable to send the verification email. Please try again later.',
                0,
                $exception
            );
        }
    }

    public function verifyChange(User $user, string $otp): void
    {
        try {
            $verified = DB::transaction(function () use ($user, $otp) {
                // Always lock the user first to keep lock ordering consistent.
                $lockedUser = User::whereKey($user->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $verification = EmailChangeVerification::where(
                    'user_id',
                    $lockedUser->getKey()
                )->lockForUpdate()->first();

                if (!$verification || $verification->verified_at) {
                    throw ValidationException::withMessages([
                        'otp' => 'No active email-change verification was found.',
                    ]);
                }

                if (
                    $verification->current_email !== $lockedUser->email ||
                    $verification->expires_at->isPast()
                ) {
                    throw ValidationException::withMessages([
                        'otp' => 'This verification code has expired. Request a new code.',
                    ]);
                }

                if ($verification->attempts >= 5) {
                    throw ValidationException::withMessages([
                        'otp' => 'Maximum verification attempts exceeded. Request a new code.',
                    ]);
                }

                if (!Hash::check($otp, $verification->otp_hash)) {
                    $verification->increment('attempts');

                    // Return normally so the failed attempt is committed.
                    return false;
                }

                if (
                    User::where('email', $verification->new_email)
                        ->where('id', '!=', $lockedUser->getKey())
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'email' => 'This email address is already registered.',
                    ]);
                }

                $lockedUser->forceFill([
                    'email' => $verification->new_email,
                    'email_verified_at' => now(),
                ])->save();

                $verification->update([
                    'verified_at' => now(),
                    'otp_hash' => Hash::make((string) random_int(100000, 999999)),
                ]);

                return true;
            });
        } catch (QueryException $exception) {
            $errorInfo = $exception->errorInfo;

            $isEmailDuplicate =
                ($errorInfo[0] ?? null) === '23000'
                && (int) ($errorInfo[1] ?? 0) === 1062
                && str_contains(
                    $exception->getMessage(),
                    'users_email_unique'
                );

            if (!$isEmailDuplicate) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'email' => 'This email address has just been registered by another user. Please request a different email address.',
            ]);
        }

        if (!$verified) {
            throw ValidationException::withMessages([
                'otp' => 'The verification code is incorrect.',
            ]);
        }

        event(new Verified($user->fresh()));
    }
}
