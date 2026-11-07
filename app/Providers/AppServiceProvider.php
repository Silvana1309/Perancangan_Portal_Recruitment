<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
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
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Verifikasi email akun pelamar Space & Shapes')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Klik tombol di bawah untuk memverifikasi email Anda sebelum melamar lowongan.')
            ->action('Verifikasi email', $url)
            ->line('Link ini berlaku selama '.config('auth.verification.expire', 60).' menit. Abaikan email ini jika Anda tidak membuat akun.')
            ->salutation('Salam, Tim Space & Shapes'));
    }
}
