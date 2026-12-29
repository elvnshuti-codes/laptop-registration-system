<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// The permission for the Feedback insights screen. Roles that already see the summary reports get it too;
// the Administrator can give it to, or take it from, anyone on the User access screen.
return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::findOrCreate('view feedback insights', 'web');

        foreach (Role::all() as $role) {
            if ($role->name !== 'Administrator' && $role->hasPermissionTo('view reports')) {
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'view feedback insights')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};