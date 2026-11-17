<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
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

        ResetPassword::toMailUsing(fn (object $notifiable, string $token) => (new MailMessage)
            ->subject('Atur ulang kata sandi akun Space & Shapes')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun pelamar Anda.')
            ->action('Buat kata sandi baru', url(route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()], false)))
            ->line('Link ini berlaku selama '.config('auth.passwords.users.expire', 60).' menit. Abaikan email ini jika Anda tidak meminta atur ulang kata sandi; kata sandi Anda tidak akan berubah.')
            ->salutation('Salam, Tim Space & Shapes'));
    }
}
