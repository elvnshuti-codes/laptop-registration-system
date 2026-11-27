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
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('is_vip')->default(false)->after('is_active');
            $table->string('vip_code', 20)->nullable()->unique()->after('is_vip');
            $table->unsignedBigInteger('vip_marked_by')->nullable()->after('vip_code');
            $table->timestamp('vip_marked_at')->nullable()->after('vip_marked_by');
        });

        // Admin decides who may mark staff as VIPs (Admin always can).
        Permission::findOrCreate('manage staff vips', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['vip_code']);
            $table->dropColumn(['is_vip', 'vip_code', 'vip_marked_by', 'vip_marked_at']);
        });
    }
};