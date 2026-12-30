<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some databases got this table from the SQL dump, without a migration record
        if (Schema::hasTable('leave_requests')) {
            return;
        }

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('leave_type', 20)->default('annual');
            $table->date('leave_date')->index();
            $table->string('reason', 255);
            $table->string('status', 30)->default('pending_review')->index();
            $table->decimal('risk_score', 5, 2)->default(0);
            $table->unsignedTinyInteger('autonomy_tier')->default(2);
            $table->string('tier_label', 60)->default('Tier 2: Draft for Approval');
            $table->json('ai_assessment');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_comment')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
