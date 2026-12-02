<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Illuminate\Support\Facades\Cache;

/**
 * Applicant email verification with a 6-digit code instead of a link: easier to use (copy the code, no link to open
 * in the right browser) and the email carries no link, which also keeps it out of spam. The code is tied to the
 * account, so it can be read on a phone and typed on a laptop. Only a keyed hash of the code is stored.
 */
class EmailVerificationCode
{
    public const TTL_MINUTES = 30;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_AFTER_SECONDS = 60;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user), [
            'code_hash' => $this->hash($user, $code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
            'sent_at' => now()->getTimestamp(),
            'attempts' => 0,
        ], now()->addMinutes(self::TTL_MINUTES));

        $user->notify(new VerifyEmailCode($code, self::TTL_MINUTES));
    }

    /**
     * Returns null when the code is right (and clears it), otherwise the error message to show.
     */
    public function check(User $user, string $code): ?string
    {
        $pending = Cache::get($this->key($user));

        if (! $pending || now()->getTimestamp() > $pending['expires_at']) {
            Cache::forget($this->key($user));

            return 'Kode sudah kedaluwarsa atau belum dikirim. Klik "Kirim ulang kode" untuk mendapatkan kode baru.';
        }

        if (! hash_equals($pending['code_hash'], $this->hash($user, preg_replace('/\D/', '', $code)))) {
            $pending['attempts']++;
            if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($this->key($user));

                return 'Terlalu banyak kode salah. Klik "Kirim ulang kode" untuk mendapatkan kode baru.';
            }
            Cache::put($this->key($user), $pending, now()->setTimestamp($pending['expires_at']));

            return 'Kode salah. Sisa percobaan: '.(self::MAX_ATTEMPTS - $pending['attempts']).'.';
        }

        Cache::forget($this->key($user));

        return null;
    }

    public function secondsUntilResend(User $user): int
    {
        $sentAt = Cache::get($this->key($user))['sent_at'] ?? 0;

        return max(0, $sentAt + self::RESEND_AFTER_SECONDS - now()->getTimestamp());
    }

    private function key(User $user): string
    {
        return 'email-verification-code:'.$user->id;
    }

    private function hash(User $user, string $code): string
    {
        // Bound to the user and email, so a code can never verify another account or a changed address.
        return hash_hmac('sha256', $user->id.'|'.$user->email.'|'.$code, (string) config('app.key'));
    }
}
