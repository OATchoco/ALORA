<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('employee_code', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('full_name', 120);
            $table->string('email', 120)->unique();
            $table->string('position', 100);
            $table->string('employment_status', 30)->default('active');
            $table->decimal('base_salary_rm', 10, 2);
            $table->decimal('allowance_rm', 10, 2)->default(0.00);
            $table->unsignedSmallInteger('annual_leave_balance')->default(14);
            $table->unsignedSmallInteger('medical_leave_balance')->default(14);
            $table->date('hired_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
