<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailCode extends Notification
{
    public function __construct(public string $code, public int $minutes) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi email akun pelamar Space & Shapes')
            ->greeting('Halo '.$notifiable->nama.',')
            ->line('Terima kasih sudah mendaftar. Masukkan kode berikut di halaman verifikasi untuk mengaktifkan akun pelamarmu:')
            ->line('# '.substr($this->code, 0, 3).' '.substr($this->code, 3))
            ->line("Kode berlaku {$this->minutes} menit. Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku dari Space & Shapes.")
            ->line('Abaikan email ini jika kamu tidak mendaftar di portal karier Space & Shapes.')
            ->salutation('Salam, Tim Space & Shapes');
    }
}
