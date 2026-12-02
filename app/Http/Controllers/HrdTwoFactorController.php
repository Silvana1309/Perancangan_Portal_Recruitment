<?php

namespace App\Http\Controllers;

use App\Support\HrdTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class HrdTwoFactorController extends Controller
{
    public function __construct(private HrdTwoFactor $twoFactor) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->twoFactor->pendingUser($request);
        if (! $user) {
            return to_route('hrd.login');
        }

        return view('auth.hrd-two-factor', [
            'maskedEmail' => $this->mask($user->email),
            'minutes' => HrdTwoFactor::CODE_TTL_MINUTES,
            'resendIn' => $this->twoFactor->secondsUntilResend($request),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Masukkan kode 6 angka dari email.']);

        [$user, $error, $remember] = $this->twoFactor->verify($request, $request->string('code')->toString());

        if ($error) {
            // Without a pending login the visitor has to start again from the password step.
            return $this->twoFactor->pendingUser($request)
                ? back()->withErrors(['code' => $error])
                : to_route('hrd.login')->withErrors(['email' => $error]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return to_route('hrd.dashboard');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->twoFactor->pendingUser($request);
        if (! $user) {
            return to_route('hrd.login');
        }

        if (($wait = $this->twoFactor->secondsUntilResend($request)) > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        try {
            $this->twoFactor->start($request, $user, $this->twoFactor->remember($request));
        } catch (Throwable $exception) {
            Log::error('HRD login code could not be sent.', ['user_id' => $user->id, 'exception' => $exception]);

            return to_route('hrd.login')->withErrors(['email' => 'Kode verifikasi gagal dikirim. Coba masuk lagi beberapa saat lagi.']);
        }

        return back()->with('success', 'Kode baru sudah dikirim. Kode sebelumnya tidak berlaku lagi.');
    }

    private function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2) + [1 => ''];

        return mb_substr($name, 0, 2).str_repeat('•', max(1, mb_strlen($name) - 2)).'@'.$domain;
    }
}
