<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Staff check-out codes: a letter and three digits on every staff entry, printed on the ticket and sent by SMS.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
        });

        Schema::table('staff_entries', function (Blueprint $table) {
            $table->string('checkout_code', 4)->nullable();
            // Filled only while the entry is open, so two open entries can never share a code.
            $table->string('open_checkout_code', 4)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->unsignedTinyInteger('code_failures')->default(0);
            $table->timestamp('code_locked_at')->nullable();
        });

        // Entries already open get a code too, so they can still be checked out.
        $letters = 'ABCDEFGHJKLMNPRSTUVWXYZ';
        $used = [];
        foreach (DB::table('staff_entries')->whereNull('checked_out_at')->pluck('id') as $id) {
            do {
                $code = $letters[random_int(0, strlen($letters) - 1)] . random_int(100, 999);
            } while (isset($used[$code]));

            $used[$code] = true;
            DB::table('staff_entries')->where('id', $id)->update(['checkout_code' => $code, 'open_checkout_code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('staff_entries', function (Blueprint $table) {
            $table->dropUnique(['open_checkout_code']);
            $table->dropColumn(['checkout_code', 'open_checkout_code', 'phone', 'code_failures', 'code_locked_at']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};