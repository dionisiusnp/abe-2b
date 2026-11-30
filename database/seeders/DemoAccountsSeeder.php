<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun uji untuk pengembangan lokal.
 *
 * Seeder ini **sengaja tidak dipanggil** oleh `DatabaseSeeder`, karena
 * `DatabaseSeeder` ikut berjalan saat deploy produksi dan produksi tidak
 * boleh punya akun dengan kata sandi yang tertulis di repo.
 *
 * Jalankan hanya di mesin pengembang:
 *
 *     php artisan db:seed --class=DemoAccountsSeeder
 *
 * Kata sandi diambil dari `.env` bila tersedia, supaya nilai yang tertulis
 * di sini tidak dipakai ulang di lingkungan lain. Akun demo selalu disetel
 * ulang ke kata sandi tersebut agar kredensial yang dibagikan ke pengembang
 * tidak pernah basi; akun nyata tidak pernah disentuh seeder ini.
 */
class DemoAccountsSeeder extends Seeder
{
    /** @var array<int, array{email: string, name: string, role: string, env: string, fallback: string}> */
    private array $accounts = [
        [
            'email' => 'inspector@example.test',
            'name' => 'Inspektur Lapangan',
            'role' => 'inspector',
            'env' => 'DEMO_INSPECTOR_PASSWORD',
            'fallback' => 'Inspektur-Kuat-2026!',
        ],
        [
            'email' => 'admin.teknis@example.test',
            'name' => 'Admin Teknis',
            'role' => 'admin_teknis',
            'env' => 'DEMO_ADMIN_TEKNIS_PASSWORD',
            'fallback' => 'Teknis-Kuat-2026!',
        ],
        [
            'email' => 'member@example.test',
            'name' => 'Anggota Tim',
            'role' => 'member',
            'env' => 'DEMO_MEMBER_PASSWORD',
            'fallback' => 'Member-Kuat-2026!',
        ],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoAccountsSeeder menolak berjalan di produksi.');

            return;
        }

        // Role dan permission wajib ada lebih dulu; pada instalasi baru
        // akun demo dibuat sebelum `DatabaseSeeder` pernah dijalankan.
        $this->call(RolesAndPermissionsSeeder::class);

        foreach ($this->accounts as $account) {
            $password = (string) env($account['env'], '');
            $password = $password !== '' ? $password : $account['fallback'];

            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'must_change_password' => false,
                    'terms_accepted_at' => now(),
                    'terms_version' => (string) config('legal.version', '1.0'),
                    'is_active' => true,
                    'locale' => 'id',
                    'timezone' => 'Asia/Jakarta',
                ],
            );

            $user->syncRoles([$account['role']]);
            $this->command?->info(sprintf(
                '%-28s role=%-12s siap dipakai',
                $account['email'],
                $account['role'],
            ));
        }

        $this->command?->newLine();
        $this->command?->line('Kata sandi: '.implode(', ', array_map(
            fn (array $account): string => $account['env'],
            $this->accounts,
        )).' di .env, atau nilai fallback di seeder ini.');
    }
}
