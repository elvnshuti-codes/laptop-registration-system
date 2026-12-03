<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The moment a device was added to an entry: devices can be added to an open entry on a later day.
        Schema::table('staff_entry_devices', function (Blueprint $table) {
            $table->timestamp('added_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('staff_entry_devices', function (Blueprint $table) {
            $table->dropColumn('added_at');
        });
    }
};