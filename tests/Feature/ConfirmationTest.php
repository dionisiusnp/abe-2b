<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konfirmasi wajib di server (Section 11.6.A): route destruktif menolak
 * request tanpa `_confirmed=1`, termasuk saat JS tidak pernah berjalan.
 */
class ConfirmationTest extends TestCase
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

    public function test_deactivation_without_confirmation_is_rejected(): void
    {
        $member = User::factory()->create();
        $member->assignRole('member');

        $this->actingAs($this->superadmin)
            ->post(route('users.toggle', $member))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.dialog.required'));

        $this->assertTrue($member->fresh()->is_active);
    }

    public function test_delete_without_confirmation_is_rejected(): void
    {
        $member = User::factory()->create();
        $member->assignRole('member');

        $this->actingAs($this->superadmin)
            ->delete(route('users.destroy', $member), ['_confirmed' => '0'])
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.dialog.required'));

        $this->assertNotNull($member->fresh());
    }

    public function test_account_deletion_without_confirmation_is_rejected(): void
    {
        $user = User::factory()->create();
        $user->assignRole('member');

        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.dialog.required'));

        $this->assertAuthenticated();
        $this->assertNotNull($user->fresh());
    }

    public function test_missing_confirmation_returns_json_for_api_requests(): void
    {
        $member = User::factory()->create();
        $member->assignRole('member');

        $this->actingAs($this->superadmin)
            ->postJson(route('users.toggle', $member))
            ->assertStatus(423)
            ->assertJsonPath('errors._confirmed.0', __('ui.dialog.required'));

        $this->assertTrue($member->fresh()->is_active);
    }
}
