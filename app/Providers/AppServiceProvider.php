<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The "forgot password" email, worded for MotoCare riders and staff.
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Reset your MotoCare password')
            ->greeting("Hello {$user->full_name},")
            ->line('We received a request to reset the password of your MotoCare account.')
            ->action('Set a new password', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('This link works for 60 minutes and can be used once.')
            ->line('If you did not ask for this, you can ignore this email. Your password stays the same.')
            ->salutation('Dike Garage · MotoCare'));
    }
}
