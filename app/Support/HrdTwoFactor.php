<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\HrdLoginCode;
use Illuminate\Http\Request;

/**
 * Second login step for HRD: after the password is correct, a one-time 6-digit code is emailed and must be
 * entered before the session is logged in. Only a keyed hash of the code is kept, in the visitor's own session.
 */
class HrdTwoFactor
{
    public const SESSION_KEY = 'hrd_two_factor';

    public const CODE_TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_AFTER_SECONDS = 60;

    public static function enabled(): bool
    {
        return (bool) config('app.hrd_two_factor', true);
    }

    /**
     * Creates a new code for the user and emails it. Throws if the email cannot be sent.
     */
    public function start(Request $request, User $user, bool $remember): void
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $request->session()->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'remember' => $remember,
            'code_hash' => $this->hash($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES)->getTimestamp(),
            'sent_at' => now()->getTimestamp(),
            'attempts' => 0,
        ]);

        try {
            $user->notify(new HrdLoginCode($code, self::CODE_TTL_MINUTES, (string) $request->ip()));
        } catch (\Throwable $exception) {
            $this->clear($request);

            throw $exception;
        }
    }

    public function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        return $pending ? User::where('peran', 'hrd')->find($pending['user_id']) : null;
    }

    /**
     * Returns the user when the code is right, or an error message. The code is single-use: it is cleared on success,
     * on expiry, and after too many wrong tries.
     *
     * @return array{0: ?User, 1: ?string, 2: bool} [user, error, remember]
     */
    public function verify(Request $request, string $code): array
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        $user = $pending ? User::where('peran', 'hrd')->find($pending['user_id']) : null;

        if (! $pending || ! $user) {
            $this->clear($request);

            return [null, 'Sesi verifikasi sudah berakhir. Silakan masuk lagi.', false];
        }

        if (now()->getTimestamp() > $pending['expires_at']) {
            $this->clear($request);

            return [null, 'Kode sudah kedaluwarsa. Silakan masuk lagi untuk mendapatkan kode baru.', false];
        }

        if (! hash_equals($pending['code_hash'], $this->hash(preg_replace('/\D/', '', $code)))) {
            $pending['attempts']++;
            if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
                $this->clear($request);

                return [null, 'Terlalu banyak kode salah. Demi keamanan, silakan masuk lagi dari awal.', false];
            }
            $request->session()->put(self::SESSION_KEY, $pending);
            $left = self::MAX_ATTEMPTS - $pending['attempts'];

            return [$user, "Kode salah. Sisa percobaan: {$left}.", false];
        }

        $this->clear($request);

        return [$user, null, (bool) $pending['remember']];
    }

    /**
     * Seconds to wait before another code may be sent (0 = may send now).
     */
    public function secondsUntilResend(Request $request): int
    {
        $sentAt = $request->session()->get(self::SESSION_KEY.'.sent_at', 0);

        return max(0, $sentAt + self::RESEND_AFTER_SECONDS - now()->getTimestamp());
    }

    public function remember(Request $request): bool
    {
        return (bool) $request->session()->get(self::SESSION_KEY.'.remember', false);
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
