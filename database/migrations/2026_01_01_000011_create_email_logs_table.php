<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some databases got this table from the SQL dump, without a migration record
        if (Schema::hasTable('email_logs')) {
            return;
        }

        Schema::create('email_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('leave_request_id')->nullable()->constrained('leave_requests')->nullOnDelete();
            $table->foreignId('action_request_id')->nullable()->constrained('action_requests')->nullOnDelete();
            $table->string('recipient_email', 160)->index();
            $table->string('recipient_name', 120);
            $table->string('subject', 200);
            $table->longText('body_html');
            $table->text('body_text');
            $table->string('mailer_driver', 40)->default('smtp');
            $table->string('delivery_status', 30)->default('logged_only')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
