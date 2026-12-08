<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Calibration visitors are grouped: Truck driver, Truck supervisor, Calibrator or Other.
        Schema::table('visit_details', function (Blueprint $table) {
            $table->string('calibration_category', 40)->nullable();
        });

        // A delivery can now also be for an office, so the column must hold more than two values.
        Schema::table('visitor_visits', function (Blueprint $table) {
            $table->string('delivery_to', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('visit_details', function (Blueprint $table) {
            $table->dropColumn('calibration_category');
        });
    }
};