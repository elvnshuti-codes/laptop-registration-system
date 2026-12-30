<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Staff tickets carry the check-out code, so only an Administrator may reprint one, and every reprint is recorded.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_entries', function (Blueprint $table) {
            $table->unsignedSmallInteger('reprint_count')->default(0)->after('phone');
            $table->foreignId('last_reprinted_by')->nullable()->after('reprint_count')->constrained('users')->nullOnDelete();
            $table->timestamp('last_reprinted_at')->nullable()->after('last_reprinted_by');
        });
    }

    public function down(): void
    {
        Schema::table('staff_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_reprinted_by');
            $table->dropColumn(['reprint_count', 'last_reprinted_at']);
        });
    }
};