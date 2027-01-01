<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Employment Act 1955, section 60C. Being on a roster does not make somebody a shift worker, so HR Admin sets it.
        Schema::table('employees', fn (Blueprint $table) => $table->boolean('is_shift_worker')->default(false)->after('ot_eligible'));
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $table) => $table->dropColumn('is_shift_worker'));
    }
};
