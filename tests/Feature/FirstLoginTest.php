<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FirstLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_must_change_password_is_redirected_from_panel(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)
            ->get('/panel')
            ->assertRedirect(route('first-login.show'));
    }

    public function test_first_login_screen_shows_password_fields_and_consent(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)
            ->get(route('first-login.show'))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee('name="terms"', false);
    }

    public function test_first_login_rejects_missing_consent(): void
    {
        $user = User::factory()->create([
            'must_change_password' => true,
            'terms_accepted_at' => null,
            'terms_version' => null,
        ]);

        $this->actingAs($user)->post(route('first-login.store'), [
            'password' => 'rahasia-baru-1',
            'password_confirmation' => 'rahasia-baru-1',
        ])->assertSessionHasErrors('terms');

        $user->refresh();
        $this->assertTrue($user->must_change_password);
        $this->assertNull($user->terms_accepted_at);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_first_login_sets_password_and_consent(): void
    {
        $user = User::factory()->create([
            'must_change_password' => true,
            'terms_accepted_at' => null,
            'terms_version' => null,
        ]);

        $this->actingAs($user)->post(route('first-login.store'), [
            'password' => 'rahasia-baru-1',
            'password_confirmation' => 'rahasia-baru-1',
            'terms' => '1',
        ])->assertRedirect(route('panel', absolute: false));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame((string) config('legal.version'), $user->terms_version);
        $this->assertTrue(Hash::check('rahasia-baru-1', $user->password));

        $this->actingAs($user)->get('/panel')->assertOk();
    }

    public function test_terms_version_bump_forces_consent_without_password_change(): void
    {
        $user = User::factory()->create([
            'terms_version' => '0.1',
            'must_change_password' => false,
        ]);

        $this->actingAs($user)
            ->get('/panel')
            ->assertRedirect(route('first-login.show'));

        // Layar versi baru tidak memaksa ganti password.
        $this->actingAs($user)
            ->get(route('first-login.show'))
            ->assertOk()
            ->assertDontSee('name="password"', false);

        $this->actingAs($user)->post(route('first-login.store'), [
            'terms' => '1',
        ])->assertRedirect(route('panel', absolute: false));

        $user->refresh();
        $this->assertSame((string) config('legal.version'), $user->terms_version);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_legal_pages_allowed_while_first_login_pending(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/terms')->assertOk();
        $this->actingAs($user)->get('/privacy')->assertOk();
        $this->actingAs($user)->get('/sla')->assertOk();
    }

    public function test_logout_allowed_while_first_login_pending(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
