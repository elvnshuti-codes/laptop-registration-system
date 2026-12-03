<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // The Rig Officer registers visitors' devices and checks staff laptops in and out at the Rig.
        $role = Role::findOrCreate('Rig Officer', 'web');

        foreach (['manage visitor devices', 'manage staff entry'] as $name) {
            Permission::findOrCreate($name, 'web');
            $role->givePermissionTo($name);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::findByName('Rig Officer', 'web')->revokePermissionTo(['manage visitor devices', 'manage staff entry']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};