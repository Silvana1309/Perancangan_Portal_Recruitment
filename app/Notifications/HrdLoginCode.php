<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HrdLoginCode extends Notification
{
    public function __construct(public string $code, public int $minutes, public string $ip) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $time = now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i');

        return (new MailMessage)
            ->subject('Kode verifikasi login HRD Space & Shapes')
            ->greeting('Halo '.$notifiable->nama.',')
            ->line('Gunakan kode berikut untuk menyelesaikan login ke dashboard HRD:')
            ->line('# '.substr($this->code, 0, 3).' '.substr($this->code, 3))
            ->line("Kode berlaku {$this->minutes} menit dan hanya bisa dipakai satu kali. Jangan berikan kode ini kepada siapa pun.")
            ->line("Permintaan login: {$time} WIB, dari alamat IP {$this->ip}.")
            ->line('Jika Anda tidak sedang login, abaikan email ini dan segera ganti kata sandi akun HRD Anda.')
            ->salutation('Salam, Tim Space & Shapes');
    }
}
