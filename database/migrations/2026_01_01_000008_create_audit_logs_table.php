<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('action_request_id')->nullable()->constrained('action_requests')->nullOnDelete();
            $table->string('event_type', 50)->index();
            $table->string('user_role', 20)->index();
            $table->string('intent', 80)->nullable();
            $table->string('rbac_scope_checked', 60)->nullable();
            $table->decimal('risk_score', 5, 2)->nullable();
            $table->unsignedTinyInteger('autonomy_tier')->nullable();
            $table->string('status', 30)->index();
            $table->text('prompt_text')->nullable();
            $table->text('details')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
