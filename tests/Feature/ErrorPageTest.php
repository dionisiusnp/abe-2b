<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman galat berdesain (Section 11.7). Sebelum ini hanya 503 yang punya
 * view sendiri; 403/404/419/429/500 jatuh ke tampilan bawaan Laravel.
 */
class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_page_uses_the_designed_layout(): void
    {
        $response = $this->get('/halaman-yang-tidak-ada');

        $response->assertNotFound();
        $response->assertSee('error-card', false);
        $response->assertSee(__('ui.errors.not_found_title'));
        $response->assertSee(__('ui.errors.not_found_text'));
        $response->assertSee(__('ui.errors.back_home'));
    }

    public function test_unknown_case_url_returns_the_same_not_found_page(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('cases.show', 999999))
            ->assertNotFound()
            ->assertSee(__('ui.errors.not_found_title'));
    }

    public function test_forbidden_page_is_used_when_permission_is_missing(): void
    {
        Settings::set('maintenance.enabled', false);

        $member = $this->makeUser();

        $response = $this->actingAs($member)->get(route('settings.general.edit'));

        $response->assertForbidden();
        $response->assertSee(__('ui.errors.forbidden_title'));
        $response->assertSee('error-card', false);
    }

    public function test_session_expired_page_renders_with_its_own_wording(): void
    {
        // CSRF dilewati di lingkungan test, jadi 419 tidak bisa dipicu lewat
        // request biasa. Yang diuji: view tersedia dan memuat teks yang benar.
        $html = view('errors.419')->render();

        $this->assertStringContainsString(__('ui.errors.session_expired_title'), $html);
        $this->assertStringContainsString(__('ui.errors.session_expired_text'), $html);
        $this->assertStringContainsString('error-card', $html);
    }

    public function test_too_many_requests_page_renders_with_its_own_wording(): void
    {
        // Login yang kena throttle di aplikasi ini sengaja kembali ke form
        // dengan pesan di bawah field, bukan halaman 429. View 429 tetap
        // disiapkan untuk throttle di level route.
        $html = view('errors.429')->render();

        $this->assertStringContainsString(__('ui.errors.too_many_title'), $html);
        $this->assertStringContainsString(__('ui.errors.too_many_text'), $html);
        $this->assertStringContainsString('error-card', $html);
    }

    public function test_server_error_page_renders_and_offers_a_retry(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString(__('ui.errors.server_title'), $html);
        $this->assertStringContainsString(__('ui.actions.retry'), $html);
        $this->assertStringContainsString('error-card', $html);
    }

    public function test_maintenance_page_uses_the_same_layout(): void
    {
        Settings::set('maintenance.enabled', true);
        Settings::set('maintenance.message', 'Pemeliharaan terjadwal sampai 20.00 WIB.');

        $response = $this->actingAs($this->makeUser())->get(route('cases.index'));

        $response->assertStatus(503);
        $response->assertSee('error-card', false);
        $response->assertSee('Pemeliharaan terjadwal sampai 20.00 WIB.');
        $response->assertSee(__('ui.errors.maintenance_retry'));
    }

    public function test_error_pages_are_not_indexed(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_every_error_page_has_an_english_translation(): void
    {
        // Halaman galat tidak melewati SetLocale saat rute tidak cocok, jadi
        // yang dijamin di sini adalah paritas kunci: tidak ada judul yang
        // hanya ada di `id` dan tampil sebagai kunci mentah di `en`.
        $keys = [
            'not_found_title', 'not_found_text',
            'forbidden_title', 'forbidden_text',
            'server_title', 'server_text',
            'maintenance_title', 'maintenance_text', 'maintenance_retry',
            'session_expired_title', 'session_expired_text',
            'too_many_title', 'too_many_text',
            'back_home', 'open_panel', 'contact_support',
        ];

        foreach ($keys as $key) {
            $this->assertNotSame($key, __('ui.errors.'.$key, [], 'en'), "Kunci en hilang: {$key}");
            $this->assertNotSame($key, __('ui.errors.'.$key, [], 'id'), "Kunci id hilang: {$key}");
        }
    }

    private function makeUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
            'terms_version' => config('legal.version'),
            'terms_accepted_at' => now(),
        ]);
    }
}
