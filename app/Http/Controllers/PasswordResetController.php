<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

/**
 * "Lupa kata sandi" for applicant accounts. HRD accounts are reset by the admin from the console.
 */
class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        try {
            $status = Password::sendResetLink(['email' => $request->string('email')->toString(), 'peran' => 'applicant']);
        } catch (Throwable $exception) {
            Log::error('Password reset email could not be sent.', ['exception' => $exception]);

            return back()->withErrors(['email' => 'Email atur ulang kata sandi gagal dikirim. Coba lagi beberapa saat lagi.'])->onlyInput('email');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Tunggu sebentar sebelum meminta link baru.'])->onlyInput('email');
        }

        // Same message whether or not the email is registered, so the form cannot be used to probe accounts.
        return back()->with('success', 'Jika email tersebut terdaftar sebagai akun pelamar, link atur ulang kata sandi sudah kami kirim. Cek kotak masuk atau folder spam.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            [...$validated, 'peran' => 'applicant'],
            function (User $user, string $password) {
                $user->forceFill(['kata_sandi' => $password, 'token_ingat' => Str::random(60)]);
                // Opening the link from the inbox proves the applicant owns this email.
                $user->email_terverifikasi_pada ??= now();
                $user->save();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link atur ulang tidak valid atau sudah kedaluwarsa. Minta link baru dari halaman lupa kata sandi.'])->onlyInput('email');
        }

        return to_route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }
}
