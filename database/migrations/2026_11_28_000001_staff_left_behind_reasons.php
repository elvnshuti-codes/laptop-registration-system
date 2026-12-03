<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Why a device stayed inside when its owner checked out.
        Schema::table('staff_entry_devices', function (Blueprint $table) {
            $table->string('left_reason', 60)->nullable();
            $table->string('left_note', 300)->nullable();
            $table->unsignedBigInteger('left_recorded_by')->nullable();
            $table->timestamp('left_recorded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('staff_entry_devices', function (Blueprint $table) {
            $table->dropColumn(['left_reason', 'left_note', 'left_recorded_by', 'left_recorded_at']);
        });
    }
};