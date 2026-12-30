<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_holidays', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->date('holiday_date');
            $table->string('holiday_name', 120);
            $table->string('jurisdiction', 10)->default('federal');
            $table->string('state_code', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['holiday_date', 'state_code']);
        });

        // Only holidays with a fixed calendar date. Movable ones must be added from the gazetted list.
        foreach ([2026, 2027] as $year) {
            foreach (['05-01' => 'Hari Pekerja', '08-31' => 'Hari Kebangsaan', '09-16' => 'Hari Malaysia', '12-25' => 'Hari Krismas'] as $monthDay => $name) {
                DB::table('public_holidays')->insert([
                    'holiday_date' => "{$year}-{$monthDay}",
                    'holiday_name' => $name,
                    'jurisdiction' => 'federal',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public_holidays');
    }
};
