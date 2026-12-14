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
        // Where a guard can be deployed (grouped by area, e.g. Standard House > Entrance).
        Schema::create('guard_posts', function (Blueprint $table) {
            $table->id();
            $table->string('area', 80)->nullable();
            $table->string('name', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Weapons and tools a guard can be deployed with. A firearm also records seal numbers.
        Schema::create('guard_equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->boolean('is_firearm')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('guard_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // The register of security officers. The card carries card_code as a barcode.
        Schema::create('guards', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('serial_no')->nullable();
            $table->string('full_name', 150);
            $table->string('guard_number', 60)->unique();
            $table->string('card_code', 40)->unique();
            $table->string('phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // One clock-in. open_guard_id is set while the guard is on duty and is unique, so nobody is on duty twice.
        Schema::create('guard_duties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guard_id')->constrained('guards');
            $table->date('duty_date');
            $table->foreignId('guard_post_id')->constrained('guard_posts');
            $table->foreignId('guard_shift_id')->constrained('guard_shifts');
            $table->string('phone', 20)->nullable();
            $table->string('checkout_code', 4);
            $table->unsignedBigInteger('open_guard_id')->nullable()->unique();
            $table->foreignId('checked_in_by')->nullable()->constrained('users');
            $table->timestamp('checked_in_at');
            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users');
            $table->timestamps();

            // A code is never reused on the same day.
            $table->unique(['duty_date', 'checkout_code']);
        });

        // The weapons and tools taken on a duty, and whether each came back at clock-out.
        Schema::create('guard_duty_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guard_duty_id')->constrained('guard_duties')->cascadeOnDelete();
            $table->foreignId('guard_equipment_id')->constrained('guard_equipment');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('seal_numbers', 255)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->string('not_returned_reason', 255)->nullable();
            $table->timestamps();
        });

        // Starting lists. Admin can add, rename and remove any of them.
        $now = now();
        foreach ([
            ['Standard House', 'Entrance'], ['Standard House', '1st floor'], ['Standard House', '2nd floor'],
            ['Standard House', '3rd floor'], ['Standard House', '4th floor'], ['Rig', 'Rig'], ['Sample House', 'Sample House'],
        ] as [$area, $name]) {
            DB::table('guard_posts')->insert(['area' => $area, 'name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach ([['Gun', true], ['Handcuffs', false], ['Bayonet', false], ['Radio call', false]] as [$name, $firearm]) {
            DB::table('guard_equipment')->insert(['name' => $name, 'is_firearm' => $firearm, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach (['Day', 'Night', 'Weekend'] as $name) {
            DB::table('guard_shifts')->insert(['name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }

        // Access: the desk role, and a setup permission that only Admin holds.
        foreach (['manage guard desk', 'manage guard setup'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Role::findOrCreate('Guard Desk Officer', 'web')->givePermissionTo(['manage guard desk']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('guard_duty_items');
        Schema::dropIfExists('guard_duties');
        Schema::dropIfExists('guards');
        Schema::dropIfExists('guard_shifts');
        Schema::dropIfExists('guard_equipment');
        Schema::dropIfExists('guard_posts');
    }
};