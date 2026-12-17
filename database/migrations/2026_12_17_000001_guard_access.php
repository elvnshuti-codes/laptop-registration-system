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
        // A guard can have a login account.
        Schema::table('guards', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('phone')->constrained('users')->nullOnDelete();
        });

        // Which checkpoint a deployment place belongs to (main_gate, standard_entry, sample_entry, rig).
        Schema::table('guard_posts', function (Blueprint $table) {
            $table->string('checkpoint', 30)->nullable()->after('name');
        });

        // A guard asks to work at a checkpoint they are not deployed at. Valid only for that duty.
        Schema::create('guard_access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('guard_duty_id')->constrained('guard_duties')->cascadeOnDelete();
            $table->string('checkpoint', 30);
            $table->string('reason', 255)->nullable();
            $table->string('status', 10)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['guard_duty_id', 'checkpoint']);
        });

        // Link the starting places to their checkpoints, and add the Main Gate.
        DB::table('guard_posts')->where('area', 'Standard House')->where('name', 'Entrance')->update(['checkpoint' => 'standard_entry']);
        DB::table('guard_posts')->where('area', 'Sample House')->update(['checkpoint' => 'sample_entry']);
        DB::table('guard_posts')->where('area', 'Rig')->update(['checkpoint' => 'rig']);
        if (! DB::table('guard_posts')->where('checkpoint', 'main_gate')->exists()) {
            DB::table('guard_posts')->insert([
                'area' => 'Main Gate', 'name' => 'Main Gate', 'checkpoint' => 'main_gate',
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // The role for guards who operate the kiosks. Which checkpoint they can open depends on their deployment.
        foreach (['manage gate visitors', 'manage visitor devices', 'manage staff entry', 'manage rig checkpoint', 'use kiosk mode'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Role::findOrCreate('Security Guard', 'web')->givePermissionTo([
            'manage gate visitors', 'manage visitor devices', 'manage staff entry', 'manage rig checkpoint', 'use kiosk mode',
        ]);

        // Decides guard access requests. Not tied to any role: the administrator grants it to people one by one.
        Permission::findOrCreate('approve guard access', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('guard_access_requests');
        Schema::table('guard_posts', function (Blueprint $table) {
            $table->dropColumn('checkpoint');
        });
        Schema::table('guards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};