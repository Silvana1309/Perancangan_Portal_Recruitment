<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            'applicationCount' => $user->jobApplications()->count(),
            'activeApplicationCount' => $user->jobApplications()->whereIn('status', ['new', 'reviewing', 'interview'])->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{8,30}$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ]);

        // Form field => database column.
        $columns = ['name' => 'nama', 'phone' => 'no_telepon', 'city' => 'domisili', 'portfolio_url' => 'url_portofolio'];
        $request->user()->update(collect($data)->mapWithKeys(fn ($value, $field) => [$columns[$field] => $value])->all());

        return to_route('profile.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['kata_sandi' => $validated['password']]);
        $request->session()->regenerate();

        return to_route('profile.show')->with('success', 'Kata sandi berhasil diganti.');
    }
}
