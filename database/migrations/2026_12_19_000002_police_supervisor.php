<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // Which units a guard-desk user handles. A user with no rows here handles every unit.
        Schema::create('guard_unit_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guard_unit_id')->constrained('guard_units')->cascadeOnDelete();
            $table->unique(['user_id', 'guard_unit_id']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // The supervisor of the police officers: the same desk as the Guard Desk Officer. The administrator
        // limits it to the police unit on the Units screen.
        $role = Role::findOrCreate('Police Supervisor', 'web');
        $role->givePermissionTo(Permission::findOrCreate('manage guard desk', 'web'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('guard_unit_user');
        DB::table('roles')->where('name', 'Police Supervisor')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};