<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(Request $request): View
    {
        $redirect = $request->query('redirect');
        $redirectHost = is_string($redirect) ? parse_url($redirect, PHP_URL_HOST) : null;
        $redirectPath = is_string($redirect) ? parse_url($redirect, PHP_URL_PATH) : null;

        if ($redirectHost === $request->getHost() && is_string($redirectPath) && str_starts_with($redirectPath, '/lowongan/')) {
            $request->session()->put('url.intended', $redirect);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (! $this->attemptLogin($request, 'applicant')) {
            return $this->failedLogin();
        }

        return redirect()->intended(route('applications.index'));
    }

    public function hrdLoginForm(): View
    {
        return view('auth.hrd-login');
    }

    public function hrdLogin(Request $request): RedirectResponse
    {
        if (! $this->attemptLogin($request, 'hrd')) {
            return $this->failedLogin();
        }

        $request->session()->forget('url.intended');

        return to_route('hrd.dashboard');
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

        if (! Auth::attempt([...$credentials, 'role' => $role], $request->boolean('remember'))) {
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

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            ...$validated,
            'role' => 'applicant',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if (! $this->sendVerificationEmail($user)) {
            return to_route('verification.notice')->withErrors([
                'email' => 'Akun dibuat, tetapi email verifikasi gagal dikirim. Coba kirim ulang beberapa saat lagi.',
            ]);
        }

        return to_route('verification.notice')->with('success', 'Akun berhasil dibuat. Cek email Anda untuk verifikasi sebelum melamar.');
    }

    public function verificationNotice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('applications.index');
        }

        return view('auth.verify-email');
    }

    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::where('role', 'applicant')->find($id);

        abort_unless($user && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $message = 'Email berhasil diverifikasi. Sekarang Anda dapat melamar lowongan.';

        if ($request->user()?->is($user)) {
            return to_route('applications.index')->with('success', $message);
        }

        return to_route('login')->with('success', $message.' Silakan masuk.');
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('applications.index');
        }

        if (! $this->sendVerificationEmail($request->user())) {
            return back()->withErrors(['email' => 'Email verifikasi gagal dikirim. Coba lagi beberapa saat lagi.']);
        }

        return back()->with('success', 'Link verifikasi baru sudah dikirim ke '.$request->user()->email.'.');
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

        return to_route($wasHrd ? 'hrd.login' : 'vacancies.index')->with('success', 'Anda berhasil keluar.');
    }
}
