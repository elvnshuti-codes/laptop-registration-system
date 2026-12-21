<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indexes for the questions the system asks all day: "visits at this site between these dates",
    // "who is inside now", "duties on this date". Nothing the user sees changes; the answers come faster
    // as the tables grow.
    private const INDEXES = [
        'visitor_visits' => [
            'visits_site_in_idx' => ['site', 'gate_checked_in_at'],
            'visits_site_out_idx' => ['site', 'gate_checked_out_at'],
            'visits_in_idx' => ['gate_checked_in_at'],
        ],
        'visitor_devices' => [
            'vdev_visit_out_idx' => ['visitor_visit_id', 'device_checked_out_at'],
        ],
        'staff_entries' => [
            'sentry_location_in_idx' => ['location', 'checked_in_at'],
            'sentry_in_idx' => ['checked_in_at'],
        ],
        'guard_duties' => [
            'gduty_guard_date_idx' => ['guard_id', 'duty_date'],
            'gduty_out_idx' => ['checked_out_at'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach ($indexes as $name => $columns) {
                    $t->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach (array_keys($indexes) as $name) {
                    $t->dropIndex($name);
                }
            });
        }
    }
};