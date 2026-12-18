<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lets an import flag an employee record for a person to check.
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('needs_review')->default(false);
            $table->string('review_note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['needs_review', 'review_note']);
        });
    }
};