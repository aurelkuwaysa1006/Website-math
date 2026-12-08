<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-admin-user')]
#[Description('Create the single administrator account without exposing credentials in source code')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        if (User::query()->where('is_admin', true)->exists()) {
            $this->error('Akun admin sudah tersedia.');

            return self::FAILURE;
        }

        $name = $this->ask('Nama admin', 'Bu Irma');
        $email = $this->ask('Email admin');
        $password = $this->secret('Password admin (minimal 12 karakter)');
        $passwordConfirmation = $this->secret('Ulangi password admin');

        if ($password !== $passwordConfirmation) {
            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
        ]);

        $this->info('Akun admin berhasil dibuat. Silakan masuk melalui /admin/login.');

        return self::SUCCESS;
    }
}
