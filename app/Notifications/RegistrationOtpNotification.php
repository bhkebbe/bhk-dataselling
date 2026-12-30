<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $otp
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your SSAHMAD Registration Verification Code')
            ->greeting('Hello,')
            ->line('Thank you for registering with SSAHMA.')
            ->line('Your email verification code is:')
            ->line($this->otp)
            ->line('This code will expire in 10 minutes.')
            ->line('If you did not create this account, you can safely ignore this email.')
            ->salutation('Regards, SSAHMAD');
    }
}