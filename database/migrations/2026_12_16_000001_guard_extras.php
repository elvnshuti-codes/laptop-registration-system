<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // An item the desk typed in by hand has no row in the equipment list.
        Schema::table('guard_duty_items', function (Blueprint $table) {
            $table->unsignedBigInteger('guard_equipment_id')->nullable()->change();
            $table->string('other_name', 80)->nullable()->after('guard_equipment_id');
        });

        // The attendance report. Administrators always have it; a Supervisor gets it too.
        Permission::findOrCreate('view guard attendance', 'web');
        
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('guard_duty_items', function (Blueprint $table) {
            $table->dropColumn('other_name');
        });
    }
};