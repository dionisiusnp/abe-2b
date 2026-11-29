<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_in_indonesian(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee(__('landing.hero.title', [], 'id'), false)
            ->assertSee('PT. Avia Avian')
            ->assertSee('Aliria Tech')
            ->assertSee('Versi '.app_version());
    }

    public function test_english_landing_uses_translated_copy(): void
    {
        $response = $this->get('/en');

        $response->assertOk()
            ->assertSee(__('landing.hero.title', [], 'en'), false)
            ->assertSee('<html lang="en"', false);
    }

    public function test_landing_has_no_pricing_or_donation_section(): void
    {
        $response = $this->get('/');

        $response->assertDontSee('Pricing')
            ->assertDontSee('Donasi')
            ->assertDontSee('Langganan');
    }

    public function test_landing_loads_only_its_own_assets(): void
    {
        $response = $this->get('/');

        $response->assertSee('build/assets/landing', false)
            ->assertDontSee('build/assets/panel', false)
            ->assertDontSee('build/assets/app-', false);
    }

    public function test_legal_pages_are_public_in_both_languages(): void
    {
        foreach (['/terms', '/privacy', '/sla', '/en/terms', '/en/privacy', '/en/sla'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_legal_page_shows_version_and_entity(): void
    {
        $this->get('/terms')
            ->assertOk()
            ->assertSee(__('legal.terms.title'))
            ->assertSee(config('legal.entity_name'));
    }

    public function test_locale_switch_redirects_back_and_stores_cookie(): void
    {
        $response = $this->from('/login')->get('/locale/en');

        $response->assertRedirect('/login');
        $response->assertCookie('locale', 'en');
    }

    public function test_locale_switch_ignores_unsupported_locale(): void
    {
        $response = $this->from('/login')->get('/locale/de');

        $response->assertRedirect('/login');
        $response->assertCookieMissing('locale');
    }

    public function test_footer_shows_version_and_credit_on_auth_pages(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Aliria Tech')
            ->assertSee(app_version());
    }

    public function test_invalid_versions_fall_back_to_zero(): void
    {
        config(['app.version' => 'not-a-version']);

        $this->get('/login')->assertOk()->assertSee('0.0.0');
    }

    public function test_auth_pages_do_not_use_breeze_markup(): void
    {
        foreach (['/login', '/forgot-password'] as $path) {
            $response = $this->get($path);

            $response->assertOk()
                ->assertSee('auth-card', false)
                ->assertDontSee('guest-layout', false)
                ->assertDontSee('fonts.bunny.net', false);
        }
    }

    public function test_logged_in_user_sees_panel_link_on_landing(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee(route('panel'), false);
    }

    public function test_public_pages_ignore_locale_cookie(): void
    {
        $this->withCookie('locale', 'en')
            ->get('/')
            ->assertSee(__('landing.hero.title', [], 'id'), false);

        $this->withCookie('locale', 'id')
            ->get('/en')
            ->assertSee(__('landing.hero.title', [], 'en'), false);
    }

    public function test_public_pages_ignore_account_language_preference(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'locale' => 'en',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertSee(__('landing.hero.title', [], 'id'), false);

        $this->actingAs($user)
            ->get('/en')
            ->assertSee(__('landing.hero.title', [], 'en'), false);
    }
}
