<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Visitor feedback: a private link token on each visit, and one ratings row per visit.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitor_visits', function (Blueprint $table) {
            $table->string('feedback_token', 32)->nullable()->unique();
        });

        Schema::create('visit_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_visit_id')->unique()->constrained('visitor_visits')->cascadeOnDelete();
            $table->string('site', 30)->nullable();
            $table->string('purpose')->nullable();
            $table->unsignedTinyInteger('service_rating');
            $table->unsignedTinyInteger('courtesy_rating');
            $table->unsignedTinyInteger('waiting_rating');
            $table->unsignedTinyInteger('overall_rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index('created_at', 'vfeed_created_idx');
            $table->index(['site', 'created_at'], 'vfeed_site_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_feedback');

        Schema::table('visitor_visits', function (Blueprint $table) {
            $table->dropUnique(['feedback_token']);
            $table->dropColumn('feedback_token');
        });
    }
};