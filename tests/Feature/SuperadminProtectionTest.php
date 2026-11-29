<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SuperadminProtectionTest extends TestCase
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

    public function test_last_superadmin_cannot_delete_own_account(): void
    {
        $this->actingAs($this->superadmin)
            ->delete('/profile', ['password' => 'password', '_confirmed' => '1'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertDatabaseHas('users', ['id' => $this->superadmin->getKey()]);
    }

    public function test_superadmin_can_delete_when_another_superadmin_exists(): void
    {
        $other = User::factory()->create();
        $other->assignRole('superadmin');

        $this->actingAs($this->superadmin)
            ->delete('/profile', ['password' => 'password', '_confirmed' => '1'])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('users', ['id' => $this->superadmin->getKey()]);
    }

    public function test_backend_blocks_demote_of_last_superadmin(): void
    {
        $this->assertFalse(
            Gate::forUser($this->superadmin)->allows('demote', $this->superadmin),
        );

        $other = User::factory()->create();
        $other->assignRole('superadmin');

        $this->assertTrue(
            Gate::forUser($this->superadmin)->allows('demote', $this->superadmin),
        );
    }
}
