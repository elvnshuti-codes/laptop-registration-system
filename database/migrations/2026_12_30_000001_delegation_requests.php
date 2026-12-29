<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Delegated gadget requests: a staff member asks someone else to check their gadgets in or out.
return new class extends Migration
{
    public function up(): void
    {
        // The e-mail code that proves who is asking. Only a hash of the code is kept.
        Schema::create('delegation_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('code_hash', 64);
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'expires_at'], 'dverif_emp_idx');
        });

        Schema::create('delegation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees');
            $table->string('direction', 3);                 // in = check-in, out = check-out
            $table->string('code', 5)->unique();            // letter + 3 digits + letter, never issued twice
            $table->string('status', 12)->default('active'); // active, used, cancelled (expired is worked out from expires_at)
            $table->timestamp('expires_at');
            $table->string('delegate_type', 6);             // staff or other
            $table->foreignId('delegate_employee_id')->nullable()->constrained('employees');
            $table->string('delegate_name');
            $table->string('delegate_department')->nullable();
            $table->string('delegate_id_type', 30)->nullable();
            $table->string('delegate_id_number', 50);
            $table->string('delegate_phone', 20)->nullable();
            $table->string('requested_ip', 45)->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->date('retain_until');                   // the ID details are kept 5 years; Admin can extend
            $table->timestamps();

            $table->index(['employee_id', 'status'], 'dreq_emp_idx');
            $table->index('expires_at', 'dreq_exp_idx');
        });

        Schema::create('delegation_request_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delegation_request_id')->constrained('delegation_requests')->cascadeOnDelete();
            $table->foreignId('staff_device_id')->constrained('staff_devices');
            $table->timestamps();

            $table->unique(['delegation_request_id', 'staff_device_id'], 'dreqdev_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delegation_request_devices');
        Schema::dropIfExists('delegation_requests');
        Schema::dropIfExists('delegation_verifications');
    }
};