<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\RealEmail;
use App\Support\EmailVerificationCode;
use App\Support\HrdTwoFactor;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function loginForm(Request $request): View
    {
        $this->rememberJobPage($request);

        return view('auth.login');
    }

    /**
     * Coming from a job page, the applicant returns there after logging in, or after signing up and verifying.
     * Only a job page on this same site is accepted, so the link cannot send anyone elsewhere.
     */
    private function rememberJobPage(Request $request): void
    {
        $redirect = $request->query('redirect');
        $redirectHost = is_string($redirect) ? parse_url($redirect, PHP_URL_HOST) : null;
        $redirectPath = is_string($redirect) ? parse_url($redirect, PHP_URL_PATH) : null;

        if ($redirectHost === $request->getHost() && is_string($redirectPath) && str_starts_with($redirectPath, '/lowongan/')) {
            $request->session()->put('url.intended', $redirect);
        }
    }

    public function login(Request $request): RedirectResponse
    {
        if (! $this->attemptLogin($request, 'applicant')) {
            return $this->failedLogin()->with('show_reset_hint', true);
        }

        return redirect()->intended(route('applications.index'));
    }

    public function hrdLoginForm(): View
    {
        return view('auth.hrd-login');
    }

    public function hrdLogin(Request $request, HrdTwoFactor $twoFactor): RedirectResponse
    {
        if (! HrdTwoFactor::enabled()) {
            if (! $this->attemptLogin($request, 'hrd')) {
                return $this->failedLogin();
            }
            $request->session()->forget('url.intended');

            return to_route('hrd.dashboard');
        }

        // Step 1: check the password without logging in; step 2 (the emailed code) completes the login.
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', $credentials['email'])->where('peran', 'hrd')->first();

        if (! $user || ! Auth::validate([...$credentials, 'peran' => 'hrd'])) {
            return $this->failedLogin();
        }

        $request->session()->regenerate();

        try {
            $twoFactor->start($request, $user, $request->boolean('remember'));
        } catch (Throwable $exception) {
            Log::error('HRD login code could not be sent.', ['user_id' => $user->id, 'exception' => $exception]);

            return back()->withErrors(['email' => 'Kode verifikasi gagal dikirim ke emailmu. Coba lagi beberapa saat lagi.'])->onlyInput('email');
        }

        return to_route('hrd.two-factor');
    }

    /**
     * Each login page only accepts accounts with its own role.
     */
    private function attemptLogin(Request $request, string $role): bool
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'peran' => $role], $request->boolean('remember'))) {
            return false;
        }

        $request->session()->regenerate();

        return true;
    }

    private function failedLogin(): RedirectResponse
    {
        return back()
            ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
            ->onlyInput('email');
    }

    public function registerForm(Request $request): View
    {
        $this->rememberJobPage($request);

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        // "Budi@Gmail.com " and "budi@gmail.com" are the same inbox, so store one form.
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email:rfc,strict', 'max:255', new RealEmail, 'unique:pengguna,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.email' => 'Format email tidak valid. Contoh yang benar: nama@gmail.com.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk, atau pakai "Lupa kata sandi?" di halaman login.',
        ]);

        $user = User::create([
            'nama' => $validated['name'],
            'email' => $validated['email'],
            'kata_sandi' => $validated['password'],
            'peran' => 'applicant',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if (! $this->sendVerificationEmail($user)) {
            return to_route('verification.notice')->withErrors([
                'email' => 'Akun dibuat, tetapi email verifikasi gagal dikirim. Coba kirim ulang beberapa saat lagi.',
            ]);
        }

        return to_route('verification.notice')->with('success', 'Akun berhasil dibuat. Kami mengirim kode 6 angka ke emailmu untuk verifikasi.');
    }

    public function verificationNotice(Request $request, EmailVerificationCode $codes): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('applications.index');
        }

        return view('auth.verify-email', [
            'minutes' => EmailVerificationCode::TTL_MINUTES,
            'resendIn' => $codes->secondsUntilResend($request->user()),
        ]);
    }

    public function verifyEmailCode(Request $request, EmailVerificationCode $codes): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return to_route('applications.index');
        }

        $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Masukkan kode 6 angka dari email.']);

        if ($error = $codes->check($user, $request->string('code')->toString())) {
            return back()->withErrors(['code' => $error]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        // Someone who tried to apply before verifying goes back to the job page they came from.
        return redirect()->intended(route('applications.index'))
            ->with('success', 'Email berhasil diverifikasi. Sekarang kamu dapat melamar lowongan.');
    }

    public function resendVerificationEmail(Request $request, EmailVerificationCode $codes): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('applications.index');
        }

        if (($wait = $codes->secondsUntilResend($request->user())) > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        if (! $this->sendVerificationEmail($request->user())) {
            return back()->withErrors(['code' => 'Email verifikasi gagal dikirim. Coba lagi beberapa saat lagi.']);
        }

        return back()->with('success', 'Kode baru sudah dikirim ke '.$request->user()->email.'. Kode sebelumnya tidak berlaku lagi.');
    }

    private function sendVerificationEmail(User $user): bool
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::error('Verification email could not be sent.', ['user_id' => $user->id, 'exception' => $exception]);

            return false;
        }

        return true;
    }

    public function logout(Request $request): RedirectResponse
    {
        $wasHrd = $request->user()->isHrd();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route($wasHrd ? 'hrd.login' : 'vacancies.index')->with('success', 'Kamu berhasil keluar.');
    }
}
