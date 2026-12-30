<?php

namespace App\Providers;

use App\Services\AirtimeToCash\Providers\AirtimeToCashProviderRegistry;
use Illuminate\Support\Facades\URL;
use App\Services\WalletService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            AirtimeToCashProviderRegistry::class,
            function () {
                return new AirtimeToCashProviderRegistry();
            }
        );
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        Event::listen(Verified::class, function (Verified $event): void {
            $user = $event->user;

            if (in_array($user->role, ['customer', 'agent'], true)) {
                app(WalletService::class)->createWallet($user);
            }
        });
        // Force HTTPS in production.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Generate the correct password-reset URL
        // depending on whether the account is an agent or customer.
        ResetPassword::createUrlUsing(
            function ($notifiable, string $token) {
                if ($notifiable->role === 'agent') {
                    return route('agent.password.reset', [
                        'token' => $token,
                        'email' => $notifiable->getEmailForPasswordReset(),
                    ]);
                }

                return route('password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
            }
        );
    }
}
