<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Support\Settings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->member = User::factory()->create();
        $this->member->assignRole('member');
    }

    public function test_only_superadmin_can_open_settings(): void
    {
        $pages = [
            route('settings.general.edit'),
            route('settings.security.edit'),
            route('settings.mail.edit'),
            route('settings.maintenance.edit'),
            route('settings.audit.index'),
            route('settings.llm.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->member)->get($url)->assertForbidden();
            $this->actingAs($this->superadmin)->get($url)->assertOk();
        }
    }

    public function test_general_settings_are_saved_and_read_back(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('settings.general.update'), [
                'name' => 'Avia Diagnostic',
                'locale' => 'en',
                'timezone' => 'Asia/Makassar',
                'theme_primary' => '#1F2F5C',
                'help_button_enabled' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.general.edit'));

        $this->assertSame('Avia Diagnostic', Settings::get('app.name'));
        $this->assertSame('en', Settings::get('app.locale'));
        $this->assertSame('Asia/Makassar', Settings::get('app.display_timezone'));
        $this->assertTrue(Settings::bool('app.help_button_enabled'));
        $this->assertDatabaseHas('settings', ['key' => 'app.name']);
    }

    public function test_general_settings_are_validated(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('settings.general.update'), [
                'name' => '',
                'locale' => 'fr',
                'timezone' => 'Mars/Olympus',
            ])
            ->assertSessionHasErrors(['name', 'locale', 'timezone']);
    }

    public function test_logo_upload_replaces_and_removes_file(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superadmin)
            ->patch(route('settings.general.update'), [
                'name' => 'Avia',
                'locale' => 'id',
                'timezone' => 'Asia/Jakarta',
                'logo' => UploadedFile::fake()->image('logo.png', 120, 40),
            ])
            ->assertSessionHasNoErrors();

        $path = Settings::get('app.logo_path');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->superadmin)
            ->patch(route('settings.general.update'), [
                'name' => 'Avia',
                'locale' => 'id',
                'timezone' => 'Asia/Jakarta',
                'remove_logo' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull(Settings::get('app.logo_path'));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_general_settings_change_is_audited(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('settings.general.update'), [
                'name' => 'Avia Baru',
                'locale' => 'id',
                'timezone' => 'Asia/Jakarta',
            ]);

        $this->assertTrue(
            Activity::query()->where('description', 'settings.general.updated')->exists(),
        );
    }

    public function test_security_settings_are_saved_and_drive_password_rules(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('settings.security.update'), [
                'password_min' => 16,
                'session_lifetime' => 240,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(16, Settings::int('security.password_min'));
        $this->assertSame(240, Settings::int('security.session_lifetime'));

        // Password 12 karakter kini terlalu pendek untuk pengguna biasa.
        $this->actingAs($this->member)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'Pendek123456',
                'password_confirmation' => 'Pendek123456',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_security_settings_reject_out_of_range_values(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('settings.security.update'), [
                'password_min' => 4,
                'session_lifetime' => 5,
            ])
            ->assertSessionHasErrors(['password_min', 'session_lifetime']);
    }

    public function test_mail_settings_are_saved_and_password_is_encrypted(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('settings.mail.update'), [
                'host' => 'smtp.example.test',
                'port' => 587,
                'username' => 'mailer@example.test',
                'password' => 'smtp-rahasia-1',
                'encryption' => 'tls',
                'from_address' => 'no-reply@example.test',
                'from_name' => 'Avia Diagnostic',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.mail.edit'));

        $this->assertSame('smtp.example.test', Settings::get('mail.host'));
        $this->assertSame('smtp-rahasia-1', Settings::get('mail.password'));

        // Nilai tersimpan di database tidak boleh berupa plaintext.
        $raw = Setting::query()->where('key', 'mail.password')->value('value');
        $this->assertNotSame('smtp-rahasia-1', $raw);
        $this->assertStringNotContainsString('smtp-rahasia-1', (string) $raw);
    }

    public function test_mail_password_survives_save_without_password_field(): void
    {
        Settings::setMany([
            'mail.host' => 'smtp.example.test',
            'mail.password' => 'awal-123',
        ]);

        $this->actingAs($this->superadmin)
            ->patch(route('settings.mail.update'), [
                'host' => 'smtp.example.test',
                'port' => 587,
                'username' => 'mailer@example.test',
                'encryption' => 'tls',
                'from_address' => 'no-reply@example.test',
                'from_name' => 'Avia',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('awal-123', Settings::get('mail.password'));
    }

    public function test_mail_settings_apply_to_runtime_config(): void
    {
        Settings::setMany([
            'mail.host' => 'smtp.khusus.test',
            'mail.port' => 465,
            'mail.encryption' => 'ssl',
        ]);

        // Provider boot ulang membaca pengaturan yang tersimpan.
        $this->app['config']->set('mail.default', 'log');
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.khusus.test', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
    }

    public function test_test_email_reports_failure_without_500(): void
    {
        Settings::setMany([
            'mail.host' => '127.0.0.1',
            'mail.port' => 1,
            'mail.encryption' => 'none',
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('settings.mail.test'), ['test_address' => 'uji@example.test'])
            ->assertRedirect(route('settings.mail.edit'))
            ->assertSessionHasErrors('mail');
    }

    public function test_maintenance_mode_blocks_non_superadmin_but_allows_legal_pages(): void
    {
        Settings::set('maintenance.enabled', true);

        $this->actingAs($this->member)
            ->get(route('cases.index'))
            ->assertStatus(503);

        $this->actingAs($this->member)
            ->get(route('terms'))
            ->assertOk();

        $this->actingAs($this->superadmin)
            ->get(route('panel'))
            ->assertOk();
    }

    public function test_maintenance_page_shows_custom_message(): void
    {
        Settings::setMany([
            'maintenance.enabled' => true,
            'maintenance.message' => 'Pemeliharaan sampai pukul 17.00 WIB.',
        ]);

        $this->actingAs($this->member)
            ->get(route('panel'))
            ->assertStatus(503)
            ->assertSee('Pemeliharaan sampai pukul 17.00 WIB.');
    }

    public function test_superadmin_can_sign_in_and_turn_maintenance_off(): void
    {
        Settings::set('maintenance.enabled', true);

        $this->post(route('login'), [
            'email' => $this->superadmin->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($this->superadmin);

        $this->patch(route('settings.maintenance.update'), ['enabled' => '0'])
            ->assertRedirect(route('settings.maintenance.edit'));

        $this->assertFalse(Settings::bool('maintenance.enabled'));
    }

    public function test_audit_log_viewer_lists_entries_and_filters(): void
    {
        activity('users')->log('users.updated');

        $this->actingAs($this->superadmin)
            ->get(route('settings.audit.index'))
            ->assertOk()
            ->assertSee('users.updated');

        $this->actingAs($this->superadmin)
            ->get(route('settings.audit.index', ['q' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->assertSee(__('settings.audit.empty'));
    }

    public function test_settings_survive_cache_flush(): void
    {
        Settings::set('app.name', 'Nama Tersimpan');
        Settings::flush();

        $this->assertSame('Nama Tersimpan', Settings::get('app.name'));
    }
}
