<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'acku:buat-admin {username : Username login admin} {--name= : Nama tampilan admin}';

    protected $description = 'Buat atau perbarui akun admin ACKU (password diminta lewat prompt)';

    public function handle(): int
    {
        $username = strtolower(trim((string) $this->argument('username')));

        if (! preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            $this->error('Username harus 3-30 karakter: huruf kecil, angka, titik, strip, atau underscore.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimal 8 karakter)');
        $confirm = (string) $this->secret('Ulangi password');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        if ($password !== $confirm) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }

        User::updateOrCreate(
            ['username' => $username],
            [
                'name' => $this->option('name') ?: $username,
                'email' => $username . '@acku.local', // kolom email bawaan Laravel wajib terisi
                'password' => $password,              // di-hash otomatis oleh cast 'hashed'
            ]
        );

        $this->info("Admin '{$username}' siap dipakai login.");

        return self::SUCCESS;
    }
}