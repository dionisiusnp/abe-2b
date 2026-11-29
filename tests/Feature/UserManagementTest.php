<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_only_superadmin_can_manage_users(): void
    {
        $this->actingAs($this->member)->get(route('users.index'))->assertForbidden();
        $this->actingAs($this->superadmin)->get(route('users.index'))->assertOk();
    }

    public function test_user_list_can_be_searched_and_filtered(): void
    {
        $inactive = User::factory()->create(['name' => 'Zulkifli Nonaktif', 'is_active' => false]);
        $inactive->assignRole('member');

        $this->actingAs($this->superadmin)
            ->get(route('users.index', ['q' => 'Zulkifli']))
            ->assertOk()
            ->assertSee('Zulkifli Nonaktif');

        $this->actingAs($this->superadmin)
            ->get(route('users.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Zulkifli Nonaktif')
            ->assertDontSee($this->member->email);
    }

    public function test_user_edit_page_is_displayed(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('users.edit', $this->member))
            ->assertOk()
            ->assertSee($this->member->email)
            ->assertSee(__('users.edit_heading'));
    }

    public function test_superadmin_can_update_name_email_and_role(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('users.update', $this->member), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.test',
                'role' => 'admin_teknis',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $member = $this->member->fresh();

        $this->assertSame('Nama Baru', $member->name);
        $this->assertSame('baru@example.test', $member->email);
        $this->assertTrue($member->hasRole('admin_teknis'));
        $this->assertFalse($member->hasRole('member'));
    }

    public function test_deactivating_user_revokes_sessions_and_blocks_login(): void
    {
        DB::table('sessions')->insert([
            'id' => 'sesi-member',
            'user_id' => $this->member->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('users.toggle', $this->member), ['_confirmed' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertFalse($this->member->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $this->member->getKey()]);

        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => $this->member->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_session_is_terminated_on_next_request(): void
    {
        $this->actingAs($this->member)->get(route('panel'))->assertOk();

        $this->member->forceFill(['is_active' => false])->save();

        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_reactivating_user_restores_login(): void
    {
        $this->member->forceFill(['is_active' => false])->save();

        $this->actingAs($this->superadmin)
            ->post(route('users.toggle', $this->member), ['_confirmed' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->member->fresh()->is_active);

        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => $this->member->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_superadmin_cannot_deactivate_self(): void
    {
        $this->actingAs($this->superadmin)
            ->post(route('users.toggle', $this->superadmin), ['_confirmed' => '1'])
            ->assertSessionHasErrors('user');

        $this->assertTrue($this->superadmin->fresh()->is_active);
    }

    public function test_last_superadmin_cannot_be_demoted(): void
    {
        $this->actingAs($this->superadmin)
            ->patch(route('users.update', $this->superadmin), [
                'name' => $this->superadmin->name,
                'email' => $this->superadmin->email,
                'role' => 'admin_teknis',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($this->superadmin->fresh()->hasRole('superadmin'));
    }

    public function test_superadmin_can_be_demoted_when_another_exists(): void
    {
        $other = User::factory()->create();
        $other->assignRole('superadmin');

        $this->actingAs($this->superadmin)
            ->patch(route('users.update', $other), [
                'name' => $other->name,
                'email' => $other->email,
                'role' => 'admin_teknis',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($other->fresh()->hasRole('admin_teknis'));
    }

    public function test_last_superadmin_cannot_be_deleted(): void
    {
        $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $this->superadmin), ['_confirmed' => '1'])
            ->assertForbidden();

        $this->assertNotNull($this->superadmin->fresh());

        $this->actingAs($this->superadmin)
            ->delete(route('profile.destroy'), ['password' => 'password', '_confirmed' => '1'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull($this->superadmin->fresh());
    }

    public function test_superadmin_can_delete_another_user(): void
    {
        $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $this->member), ['_confirmed' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $this->assertNull($this->member->fresh());
    }

    public function test_password_reset_shows_temporary_password_once(): void
    {
        $this->actingAs($this->superadmin)
            ->post(route('users.reset-password', $this->member), ['_confirmed' => '1'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('temporary_password');

        $temporary = session('temporary_password');
        $this->assertIsArray($temporary);
        $this->assertNotEmpty($temporary['value']);

        $this->assertTrue($this->member->fresh()->must_change_password);

        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => $this->member->email,
            'password' => $temporary['value'],
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_superadmin_can_resend_invitation(): void
    {
        Mail::fake();

        $pending = User::factory()->create(['password' => bcrypt('password')]);
        $pending->invitations()->create([
            'email' => $pending->email,
            'role' => 'member',
            'token_hash' => hash('sha256', 'token-lama'),
            'invited_by' => $this->superadmin->getKey(),
            'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('users.resend', $pending), ['_confirmed' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        Mail::assertSent(UserInvitationMail::class);

        // Token lama mati bersama undangan lama.
        $this->assertDatabaseMissing('user_invitations', ['token_hash' => hash('sha256', 'token-lama')]);
        $this->assertSame(1, $pending->fresh()->pendingInvitations()->count());
    }

    public function test_resend_without_pending_invitation_reports_error(): void
    {
        $this->actingAs($this->superadmin)
            ->post(route('users.resend', $this->member), ['_confirmed' => '1'])
            ->assertSessionHasErrors('user');
    }

    public function test_member_cannot_touch_user_endpoints(): void
    {
        $this->actingAs($this->member)
            ->patch(route('users.update', $this->superadmin), [
                'name' => 'Hack',
                'email' => 'hack@example.test',
                'role' => 'superadmin',
            ])
            ->assertForbidden();

        $this->actingAs($this->member)
            ->delete(route('users.destroy', $this->superadmin), ['_confirmed' => '1'])
            ->assertForbidden();
    }
}
