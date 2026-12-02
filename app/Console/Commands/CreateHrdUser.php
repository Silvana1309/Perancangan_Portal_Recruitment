<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Rules\RealEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateHrdUser extends Command
{
    protected $signature = 'hrd:create-user';

    protected $description = 'Create an HRD account for the recruitment dashboard';

    public function handle(): int
    {
        $name = $this->ask('Nama HRD');
        $email = strtolower(trim((string) $this->ask('Email HRD (harus bisa menerima kode login)')));
        $password = $this->secret('Kata sandi (minimal 8 karakter)');

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email:rfc,strict', 'max:255', new RealEmail, 'unique:pengguna,email'],
                'password' => ['required', 'string', Password::min(8)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'nama' => $name,
            'email' => $email,
            'kata_sandi' => Hash::make($password),
            'peran' => 'hrd',
        ]);

        $this->info("Akun HRD {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
