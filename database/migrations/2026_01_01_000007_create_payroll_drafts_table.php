<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_drafts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('action_request_id')->nullable()->constrained('action_requests')->nullOnDelete();
            $table->string('pay_period', 20)->index();
            $table->decimal('base_salary_rm', 10, 2);
            $table->decimal('allowance_rm', 10, 2)->default(0.00);
            $table->decimal('leave_encashment_rm', 10, 2)->default(0.00);
            $table->decimal('epf_deduction_rm', 10, 2)->default(0.00);
            $table->decimal('socso_deduction_rm', 10, 2)->default(0.00);
            $table->decimal('late_deduction_rm', 10, 2)->default(0.00);
            $table->decimal('net_salary_rm', 10, 2);
            $table->string('status', 30)->default('draft_pending_hitl')->index();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_drafts');
    }
};
