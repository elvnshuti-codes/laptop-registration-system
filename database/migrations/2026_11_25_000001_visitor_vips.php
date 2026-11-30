<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitor_visits', function (Blueprint $table) {
            $table->boolean('is_vip')->default(false)->index();
            $table->string('vip_title', 120)->nullable();
            $table->string('vip_host', 150)->nullable();
            $table->unsignedSmallInteger('vip_headcount')->nullable();
            $table->string('vip_source', 12)->nullable();
            $table->unsignedBigInteger('vip_registered_by')->nullable();
            $table->unsignedBigInteger('vip_checked_out_by')->nullable();
        });

        // Every car in a VIP's entourage.
        Schema::create('visit_vip_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_visit_id')->constrained('visitor_visits')->cascadeOnDelete();
            $table->string('plate', 20);
            $table->timestamps();
        });

        // Who may register and check out VIP visitors (Admin grants it on the User access screen).
        Permission::findOrCreate('manage vip visitors', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_vip_vehicles');

        Schema::table('visitor_visits', function (Blueprint $table) {
            $table->dropColumn(['is_vip', 'vip_title', 'vip_host', 'vip_headcount', 'vip_source', 'vip_registered_by', 'vip_checked_out_by']);
        });
    }
};