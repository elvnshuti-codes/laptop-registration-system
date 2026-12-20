<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The force or team an officer belongs to (SWATT, a police unit...). A police unit prints POLICE on cards and tickets.
        Schema::create('guard_units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('label', 20)->nullable();
            $table->boolean('is_police')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('guards', function (Blueprint $table) {
            $table->foreignId('guard_unit_id')->nullable()->constrained('guard_units')->nullOnDelete();
            $table->string('rank_title', 40)->nullable();
        });

        $now = now();
        $swatt = DB::table('guard_units')->insertGetId([
            'name' => 'SWATT', 'label' => null, 'is_police' => false, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('guard_units')->insert([
            'name' => 'Bweyogerere Police Guards', 'label' => 'POLICE', 'is_police' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Every officer registered so far is SWATT.
        DB::table('guards')->whereNull('guard_unit_id')->update(['guard_unit_id' => $swatt]);
    }

    public function down(): void
    {
        Schema::table('guards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guard_unit_id');
            $table->dropColumn('rank_title');
        });
        Schema::dropIfExists('guard_units');
    }
};