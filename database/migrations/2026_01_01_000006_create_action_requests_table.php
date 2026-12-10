<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('action_type', 60)->index();
            $table->string('title', 180);
            $table->text('summary');
            $table->decimal('risk_score', 5, 2);
            $table->unsignedTinyInteger('autonomy_tier')->index();
            $table->string('tier_label', 60);
            $table->string('status', 30)->default('pending_approval')->index();
            $table->json('fuzzy_inputs');
            $table->json('fuzzy_trace');
            $table->json('payload')->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_comment')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_requests');
    }
};
