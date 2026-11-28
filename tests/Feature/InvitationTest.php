<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\User;
use App\Models\UserInvitation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');
    }

    /** Buat undangan lewat alur resmi, kembalikan path tautan mentah. */
    private function invite(string $email, string $role = 'inspector', string $name = 'Budi'): string
    {
        Mail::fake();

        $this->actingAs($this->superadmin)->post(route('users.invite'), [
            'name' => $name,
            'email' => $email,
            'role' => $role,
        ])->assertRedirect(route('users.index'));

        $url = null;
        Mail::assertSent(UserInvitationMail::class, function (UserInvitationMail $mail) use (&$url): bool {
            $url = $mail->url;

            return true;
        });

        // Penerima membuka tautan sebagai tamu, bukan sebagai pengirim undangan.
        $this->app['auth']->guard()->logout();

        return parse_url($url, PHP_URL_PATH);
    }

    public function test_invite_requires_users_manage_permission(): void
    {
        $member = User::factory()->create();
        $member->assignRole('member');

        Mail::fake();

        $this->actingAs($member)->post(route('users.invite'), [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'role' => 'inspector',
        ])->assertForbidden();

        $this->actingAs($member)->get(route('users.index'))->assertForbidden();
    }

    public function test_superadmin_can_invite_user(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee(__('users.invite_heading'));

        $path = $this->invite('budi@example.com');

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertFalse($user->hasRole('inspector'));

        $invitation = UserInvitation::firstOrFail();
        $this->assertNull($invitation->accepted_at);
        $this->assertSame('inspector', $invitation->role);
        $this->assertSame($this->superadmin->getKey(), $invitation->invited_by);

        // Token mentah hanya ada di email; database menyimpan hash SHA-256.
        $token = substr($path, strlen('/invitations/'));
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertNotSame($token, $invitation->token_hash);
    }

    public function test_invite_rejects_already_registered_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        Mail::fake();

        $this->actingAs($this->superadmin)->post(route('users.invite'), [
            'name' => 'Existing',
            'email' => 'existing@example.com',
            'role' => 'member',
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertSame(0, UserInvitation::count());
    }

    public function test_accept_invitation_flow(): void
    {
        $path = $this->invite('budi@example.com');

        $this->get($path)->assertOk()->assertSee('name="password"', false);

        $this->post($path, [
            'name' => 'Budi Santoso',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
            'terms' => '1',
        ])->assertRedirect(route('panel', absolute: false));

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('inspector'));
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame((string) config('legal.version'), $user->terms_version);
        $this->assertTrue(Hash::check('rahasia-123', $user->password));
        $this->assertNotNull(UserInvitation::firstOrFail()->accepted_at);

        $this->actingAs($user)->get('/panel')->assertOk();
    }

    public function test_accept_requires_consent(): void
    {
        $path = $this->invite('budi@example.com');

        $this->post($path, [
            'name' => 'Budi',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
        ])->assertSessionHasErrors('terms');

        $this->assertNull(UserInvitation::firstOrFail()->accepted_at);
        $this->assertGuest();
    }

    public function test_expired_invitation_rejected_with_specific_message(): void
    {
        $user = User::factory()->create(['email' => 'expired@example.com']);
        $token = Str::random(40);

        UserInvitation::create([
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'role' => 'member',
            'token_hash' => hash('sha256', $token),
            'invited_by' => $this->superadmin->getKey(),
            'expires_at' => now()->subDay(),
        ]);

        $this->get("/invitations/{$token}")
            ->assertOk()
            ->assertSee(__('invitation.expired'));

        $this->post("/invitations/{$token}", [
            'name' => 'Expired',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
            'terms' => '1',
        ])->assertSessionHas('error');

        $this->assertNull(UserInvitation::firstOrFail()->accepted_at);
        $this->assertGuest();
    }

    public function test_used_invitation_rejected_with_specific_message(): void
    {
        $path = $this->invite('budi@example.com');

        $this->post($path, [
            'name' => 'Budi',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
            'terms' => '1',
        ])->assertRedirect(route('panel', absolute: false));

        $this->get($path)->assertOk()->assertSee(__('invitation.used'));

        $this->post($path, [
            'name' => 'Budi',
            'password' => 'rahasia-lain-1',
            'password_confirmation' => 'rahasia-lain-1',
            'terms' => '1',
        ])->assertSessionHas('error');

        // Password pertama tetap berlaku — undangan kedua tidak menimpa.
        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia-123', $user->password));
    }

    public function test_invalid_token_rejected_with_specific_message(): void
    {
        $this->get('/invitations/token-tidak-ada')
            ->assertOk()
            ->assertSee(__('invitation.invalid'));
    }

    public function test_resending_invite_invalidates_old_token(): void
    {
        $path1 = $this->invite('budi@example.com');
        $path2 = $this->invite('budi@example.com', 'member', 'Budi Baru');

        // Token lama otomatis tidak berlaku (Section 7).
        $this->get($path1)->assertSee(__('invitation.invalid'));

        $this->get($path2)->assertOk()->assertDontSee(__('invitation.invalid'));
        $this->assertSame(1, UserInvitation::count());
    }

    public function test_register_route_is_removed(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
