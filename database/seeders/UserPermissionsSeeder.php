<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $content = [
            'manage-broadcasting',
            'manage-editorial',
            'manage-media',
        ];

        $adminPermissions = [
            ...$content,
            'manage-advertising',
            'manage-settings',
            'manage-staff-users',
        ];

        $all = [...$adminPermissions, 'manage-user-groups'];

        foreach ($all as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $staff = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $super = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        // Preserve administrator-customised groups on subsequent seed runs.
        if ($staff->wasRecentlyCreated) {
            $staff->syncPermissions($content);
        }

        if ($admin->wasRecentlyCreated) {
            $admin->syncPermissions($adminPermissions);
        }

        // Keep the protected super-admin group fully provisioned.
        $super->givePermissionTo($all);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
