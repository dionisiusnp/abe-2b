<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SuperadminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_rerun_without_duplicates_or_password_overwrite(): void
    {
        config([
            'auth.superadmin.email' => 'root@example.com',
            'auth.superadmin.password' => 'password-dari-env',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SuperadminSeeder::class);

        $superadmin = User::where('email', 'root@example.com')->firstOrFail();
        $this->assertTrue($superadmin->must_change_password);

        // Pengguna mengganti password setelah seed pertama.
        $superadmin->update(['password' => 'sudah-diganti-user']);

        $countsBefore = [
            'users' => User::count(),
            'roles' => Role::count(),
            'permissions' => Permission::count(),
        ];

        // Seed ulang pada DB yang sudah berisi data (Section 6).
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SuperadminSeeder::class);

        $this->assertSame($countsBefore['users'], User::count());
        $this->assertSame($countsBefore['roles'], Role::count());
        $this->assertSame($countsBefore['permissions'], Permission::count());
        $this->assertSame(1, User::where('email', 'root@example.com')->count());

        $superadmin->refresh();
        $this->assertTrue(Hash::check('sudah-diganti-user', $superadmin->password));
        $this->assertTrue($superadmin->hasRole('superadmin'));
    }

    public function test_role_custom_never_holds_user_or_settings_management(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $customRoles = Role::whereNotIn('name', ['superadmin'])->get();

        $this->assertNotEmpty($customRoles);

        foreach ($customRoles as $role) {
            $this->assertFalse($role->hasPermissionTo('users.manage'), $role->name);
            $this->assertFalse($role->hasPermissionTo('settings.manage'), $role->name);
        }
    }
}
