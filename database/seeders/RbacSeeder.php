<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (config('marketplace.permissions') as $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission);
            }
        }

        foreach (config('marketplace.roles') as $name => $defaults) {
            $role = Role::findOrCreate($name);
            // Re-seeding must not undo changes made on the Roles page.
            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo($defaults === '*' ? config('marketplace.permissions.admin') : $defaults);
            }
        }
    }
}
