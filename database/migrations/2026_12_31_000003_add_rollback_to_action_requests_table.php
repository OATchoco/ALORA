<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('action_requests', function (Blueprint $table) {
            // The rows an action changed, before and after. Actions without it cannot be rolled back.
            $table->json('snapshot')->nullable()->after('payload');
            $table->timestamp('rolled_back_at')->nullable()->after('reviewed_at');
            $table->foreignId('rolled_back_by_user_id')->nullable()->after('rolled_back_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('action_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rolled_back_by_user_id');
            $table->dropColumn(['snapshot', 'rolled_back_at']);
        });
    }
};
