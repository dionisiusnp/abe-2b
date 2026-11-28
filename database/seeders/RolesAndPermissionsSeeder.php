<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Role & permission baku project (Section 15).
     *
     * Role custom (member, inspector, admin_teknis) sengaja tidak memegang
     * users.manage maupun settings.manage — keduanya hanya untuk superadmin.
     * Idempoten: dijalankan ulang tidak membuat baris ganda.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.manage',
            'settings.manage',
            'diagnoses.view',
            'diagnoses.manage',
            'diagnoses.approve',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'superadmin' => $permissions,
            'member' => ['diagnoses.view'],
            'inspector' => ['diagnoses.view', 'diagnoses.manage'],
            'admin_teknis' => ['diagnoses.view', 'diagnoses.approve'],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->givePermissionTo($rolePermissions);
        }
    }
}
