<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('member');
    }

    public function test_account_page_is_reachable_and_shows_sections(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee(__('account.profile_heading'))
            ->assertSee(__('account.security_heading'))
            ->assertSee(__('account.preferences_heading'))
            ->assertSee(__('account.data_heading'));
    }

    public function test_guest_cannot_open_account_page(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->actingAs($this->user)
            ->put(route('account.password.update'), [
                'current_password' => 'salah',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_password_change_respects_platform_minimum(): void
    {
        Settings::set('security.password_min', 20);

        $this->actingAs($this->user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'PendekSekali123',
                'password_confirmation' => 'PendekSekali123',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_user_can_change_password_and_other_sessions_are_revoked(): void
    {
        DB::table('sessions')->insert([
            [
                'id' => 'sesi-lama',
                'user_id' => $this->user->getKey(),
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ],
            [
                'id' => 'sesi-lain',
                'user_id' => $this->user->getKey(),
                'ip_address' => '127.0.0.2',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ],
        ]);

        $this->actingAs($this->user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        // Baris sesi lain dicabut; sesi uji ini hidup di driver array.
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain']);
        $this->assertFalse($this->user->fresh()->must_change_password);
    }

    public function test_preferences_are_saved(): void
    {
        $this->actingAs($this->user)
            ->patch(route('account.preferences.update'), [
                'locale' => 'en',
                'timezone' => 'Asia/Jayapura',
                'help_button_visible' => '1',
                'notify_recommendation' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $user = $this->user->fresh();

        $this->assertSame('en', $user->locale);
        $this->assertSame('Asia/Jayapura', $user->timezone);
        $this->assertTrue($user->help_button_visible);
        $this->assertFalse($user->notify_invitation);
        $this->assertTrue($user->notify_recommendation);
    }

    public function test_preference_locale_changes_interface_language(): void
    {
        $this->actingAs($this->user)
            ->patch(route('account.preferences.update'), ['locale' => 'en']);

        $this->actingAs($this->user->fresh())
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee(__('account.profile_heading', [], 'en'));
    }

    public function test_preferences_reject_unsupported_locale(): void
    {
        $this->actingAs($this->user)
            ->patch(route('account.preferences.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_user_can_export_their_data(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_two_factor_setup_requires_confirmation_before_activation(): void
    {
        $this->actingAs($this->user)
            ->post(route('account.two-factor.start'))
            ->assertRedirect(route('account.edit'));

        $this->assertFalse($this->user->fresh()->hasTwoFactorEnabled());

        $secret = session('account.two_factor_pending_secret');
        $this->assertNotEmpty($secret);

        $code = app(Google2FA::class)->getCurrentOtp($secret);

        $this->actingAs($this->user)
            ->post(route('account.two-factor.confirm'), ['code' => $code])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $user = $this->user->fresh();

        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertCount(8, $user->two_factor_recovery_codes);
    }

    public function test_two_factor_confirmation_rejects_wrong_code(): void
    {
        $this->actingAs($this->user)->post(route('account.two-factor.start'));

        $this->actingAs($this->user)
            ->post(route('account.two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($this->user->fresh()->hasTwoFactorEnabled());
    }

    public function test_two_factor_secret_is_stored_encrypted(): void
    {
        $this->actingAs($this->user)->post(route('account.two-factor.start'));
        $secret = session('account.two_factor_pending_secret');
        $code = app(Google2FA::class)->getCurrentOtp($secret);

        $this->actingAs($this->user)
            ->post(route('account.two-factor.confirm'), ['code' => $code]);

        $raw = DB::table('users')->where('id', $this->user->getKey())->value('two_factor_secret');

        $this->assertNotSame($secret, $raw);
        $this->assertStringNotContainsString($secret, (string) $raw);
    }

    public function test_user_can_disable_two_factor_with_password(): void
    {
        $this->enableTwoFactor();

        $this->actingAs($this->user)
            ->delete(route('account.two-factor.disable'), ['password' => 'password', '_confirmed' => '1'])
            ->assertSessionHasNoErrors();

        $user = $this->user->fresh();

        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNull($user->two_factor_secret);
    }

    public function test_login_requires_two_factor_code_when_enabled(): void
    {
        $secret = $this->enableTwoFactor();

        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        $this->get(route('two-factor.challenge'))->assertOk();

        $this->post(route('two-factor.verify'), [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertRedirect();

        $this->assertAuthenticatedAs($this->user->fresh());
    }

    public function test_login_rejects_wrong_two_factor_code(): void
    {
        $this->enableTwoFactor();

        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ]);

        $this->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_recovery_code_can_be_used_once(): void
    {
        $this->enableTwoFactor();

        $codes = $this->user->fresh()->two_factor_recovery_codes;

        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ]);

        $this->post(route('two-factor.verify'), ['code' => $codes[0]])
            ->assertRedirect();

        $this->assertAuthenticated();

        $this->assertCount(7, $this->user->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ]);

        $this->post(route('two-factor.verify'), ['code' => $codes[0]])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_two_factor_challenge_is_unreachable_without_pending_login(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    /** Aktifkan 2FA lewat alur nyata; kembalikan secret. */
    private function enableTwoFactor(): string
    {
        $this->actingAs($this->user)->post(route('account.two-factor.start'));

        $secret = (string) session('account.two_factor_pending_secret');
        $code = app(Google2FA::class)->getCurrentOtp($secret);

        $this->actingAs($this->user)
            ->post(route('account.two-factor.confirm'), ['code' => $code]);

        $this->assertTrue($this->user->fresh()->hasTwoFactorEnabled());

        // Lepaskan sesi uji supaya percobaan login berikutnya tidak
        // dialihkan middleware `guest`.
        $this->post(route('logout'));
        $this->assertGuest();

        return $secret;
    }
}
