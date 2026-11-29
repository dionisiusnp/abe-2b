<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perintah preflight Fase 8 (Section 10.1). Yang diuji adalah perilaku
 * pemeriksaan, bukan nilai konfigurasi mesin ini — asersi dibuat agar lulus
 * baik di mesin pengembang maupun di server.
 */
class DeployCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_runs_and_reports_every_check(): void
    {
        // Hasil bisa `gagal` di mesin pengembang (mis. ekstensi `zip` tidak
        // aktif di php.ini lokal), jadi yang diuji adalah cakupan laporan,
        // bukan kode keluar.
        $this->artisan('deploy:check')
            ->expectsOutputToContain('APP_KEY')
            ->expectsOutputToContain('SUPPORT_EMAIL')
            ->expectsOutputToContain('public/build/manifest.json')
            ->expectsOutputToContain('public/storage')
            ->expectsOutputToContain('QUEUE_RUNNER')
            ->run();
    }

    public function test_production_mode_fails_when_debug_is_on(): void
    {
        config(['app.env' => 'production', 'app.debug' => true]);

        $this->artisan('deploy:check --production')
            ->assertFailed()
            ->expectsOutputToContain('APP_DEBUG');
    }

    public function test_production_mode_fails_on_placeholder_superadmin_password(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://contoh.example',
            'auth.superadmin.password' => 'ChangeMe-Strong-Pass1!',
        ]);

        $this->artisan('deploy:check --production')
            ->expectsOutputToContain('SUPERADMIN_PASSWORD');
    }

    public function test_empty_legal_values_are_reported_as_failures(): void
    {
        config([
            'legal.support_email' => '',
            'legal.entity_name' => '',
        ]);

        $this->artisan('deploy:check')
            ->assertFailed()
            ->expectsOutputToContain('SUPPORT_EMAIL')
            ->expectsOutputToContain('LEGAL_ENTITY_NAME');
    }

    public function test_missing_manifest_is_reported(): void
    {
        $manifest = public_path('build/manifest.json');
        $backup = $manifest.'.test-backup';

        if (! is_file($manifest)) {
            $this->markTestSkipped('Manifest tidak ada; jalankan npm run build lebih dulu.');
        }

        rename($manifest, $backup);

        try {
            $this->artisan('deploy:check')
                ->assertFailed()
                ->expectsOutputToContain('public/build/manifest.json');
        } finally {
            rename($backup, $manifest);
        }
    }
}
