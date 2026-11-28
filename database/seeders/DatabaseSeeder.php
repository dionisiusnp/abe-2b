<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan wajib (Section 6): role & permission dulu, lalu superadmin.
     * Tidak ada akun contoh — project `single` tanpa registrasi mandiri.
     *
     * Tanpa WithoutModelEvents: Spatie Permission membersihkan cache izin
     * lewat event `saved` — event dimatikan saat seed → cache basi →
     * `givePermissionTo` gagal "no permission named ...".
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SuperadminSeeder::class,
            DiagnosisChecklistSeeder::class,
            PaintGuidelineSeeder::class,
        ]);
    }
}
