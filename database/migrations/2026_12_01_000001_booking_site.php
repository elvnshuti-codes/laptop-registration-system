<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which gate a booking is for. Every booking made so far is a Standard House booking.
        Schema::table('visitor_bookings', function (Blueprint $table) {
            $table->string('site', 20)->default('standard_house');
        });
    }

    public function down(): void
    {
        Schema::table('visitor_bookings', function (Blueprint $table) {
            $table->dropColumn('site');
        });
    }
};