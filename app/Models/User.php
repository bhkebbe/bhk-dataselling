<?php

namespace App\Models;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'referral_code',
        'referred_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }


    /**
     * Send Laravel-compatible signed email verification through Resend.
     */
    public function sendEmailVerificationNotification(): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            [
                'id' => $this->getKey(),
                'hash' => sha1($this->getEmailForVerification()),
            ]
        );

        $name = htmlspecialchars($this->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $html = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:30px auto;padding:30px;color:#172554;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px'>
                <h2 style='color:#142b55'>Verify your BHK DataSelling email address</h2>
                <p>Hello {$name},</p>
                <p>Please verify your email address to activate your account.</p>
                <p style='margin:30px 0'>
                    <a href='{$safeUrl}' style='background:#142b55;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:7px;font-weight:bold'>
                        Verify Email Address
                    </a>
                </p>
                <p>If the button does not work, use this link:</p>
                <p><a href='{$safeUrl}'>{$safeUrl}</a></p>
                <p>This verification link expires in "
                    . (int) config('auth.verification.expire', 60) .
                " minutes.</p>
                <p>If you did not create this account, you can ignore this email.</p>
                <p>Regards,<br>BHK DataSelling</p>
            </div>
        ";

        $text = "Hello {$this->name},\n\n"
            . "Please verify your BHK DataSelling email address using this link:\n"
            . "{$url}\n\n"
            . "This link expires in "
            . (int) config('auth.verification.expire', 60)
            . " minutes.\n\nRegards,\nBHK DataSelling";

        Mail::html($html, function ($message) {
            $message
                ->to($this->getEmailForVerification())
                ->subject('Verify your BHK DataSelling email address');
        });
    }

    /**
     * Send password reset using Laravel's existing role-aware URL callback.
     */
    public function sendPasswordResetNotification($token): void
    {
        $notification = new ResetPassword($token);
        $message = $notification->toMail($this);
        $url = $message->actionUrl;

        if (empty($url)) {
            throw new \RuntimeException(
                'The password reset URL could not be generated.'
            );
        }

        $name = htmlspecialchars($this->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $html = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:30px auto;padding:30px;color:#172554;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px'>
                <h2 style='color:#142b55'>Reset your BHK DataSelling password</h2>
                <p>Hello {$name},</p>
                <p>We received a request to reset your password.</p>
                <p style='margin:30px 0'>
                    <a href='{$safeUrl}' style='background:#142b55;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:7px;font-weight:bold'>
                        Reset Password
                    </a>
                </p>
                <p>If you did not request this, you can ignore this email.</p>
                <p>Regards,<br>BHK DataSelling</p>
            </div>
        ";

        $text = "Hello {$this->name},\n\n"
            . "Reset your BHK DataSelling password using this link:\n"
            . "{$url}\n\n"
            . "If you did not request this, ignore this email.\n\n"
            . "Regards,\nBHK DataSelling";

        Mail::html($html, function ($message) {
            $message
                ->to($this->getEmailForPasswordReset())
                ->subject('Reset your BHK DataSelling password');
        });
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function virtualAccount()
    {
        return $this->hasOne(VirtualAccount::class);
    }

    public function walletFundings()
    {
        return $this->hasMany(WalletFunding::class);
    }

    public function airtimeTransactions()
    {
        return $this->hasMany(AirtimeTransaction::class);
    }

    public function dataTransactions()
    {
        return $this->hasMany(DataTransaction::class);
    }

    public function earnings()
    {
        return $this->hasMany(Earning::class, 'agent_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function dataVoucherSales(): HasMany
    {
        return $this->hasMany(DataVoucherSale::class, 'user_id');
    }

    public function dataVoucherComplaints(): HasMany
    {
        return $this->hasMany(DataVoucherComplaint::class, 'customer_user_id');
    }

}
