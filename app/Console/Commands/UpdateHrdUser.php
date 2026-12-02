<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Rules\RealEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateHrdUser extends Command
{
    protected $signature = 'hrd:update-user';

    protected $description = 'Change the name, email, or password of an HRD account';

    public function handle(): int
    {
        $currentEmail = $this->ask('Email HRD saat ini');
        $user = User::where('email', $currentEmail)->where('peran', 'hrd')->first();

        if (! $user) {
            $this->error("Akun HRD dengan email {$currentEmail} tidak ditemukan.");

            return self::FAILURE;
        }

        $name = $this->ask('Nama baru (Enter = tetap)', $user->nama);
        $email = strtolower(trim((string) $this->ask('Email baru, harus bisa menerima kode login (Enter = tetap)', $user->email)));
        $password = $this->secret('Kata sandi baru, minimal 8 karakter (kosongkan = tetap)');

        if ($password) {
            $confirmation = $this->secret('Ulangi kata sandi baru');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi kata sandi tidak sama.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:150'],
                // The login code is emailed here, so the address must really receive mail.
                'email' => ['required', 'email:rfc,strict', 'max:255', new RealEmail, Rule::unique('pengguna', 'email')->ignore($user->id)],
                'password' => ['nullable', 'string', Password::min(8)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->fill(['nama' => $name, 'email' => $email]);

        if ($password) {
            $user->kata_sandi = Hash::make($password);
        }

        $user->save();

        $this->info("Akun HRD diperbarui: {$user->nama} ({$user->email}).");

        return self::SUCCESS;
    }
}
