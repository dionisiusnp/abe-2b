<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SuperadminSeeder extends Seeder
{
    /**
     * Membuat superadmin pertama dari SUPERADMIN_EMAIL/SUPERADMIN_PASSWORD.
     *
     * Idempoten (Section 6): baris sudah ada → hanya role diperiksa ulang.
     * Password yang sudah diganti pengguna tidak pernah ditimpa.
     */
    public function run(): void
    {
        $email = strtolower(trim((string) config('auth.superadmin.email')));

        if ($email === '') {
            $this->command?->error('SUPERADMIN_EMAIL belum diisi di .env — pembuatan superadmin dilewati.');

            return;
        }

        $password = (string) config('auth.superadmin.password');

        if ($password === '') {
            $password = Str::random(32);
            $this->command?->warn('SUPERADMIN_PASSWORD kosong di .env — password acak dibuat, atur ulang lewat "Lupa password".');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Superadmin',
                'password' => $password,
                'email_verified_at' => now(),
                'must_change_password' => true,
            ],
        );

        $user->assignRole('superadmin');

        $this->command?->info("Superadmin: {$email}");
    }
}
