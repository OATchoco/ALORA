<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const EPF_SOURCE = 'https://www.kwsp.gov.my/en/employer/responsibilities/mandatory-contribution';

    private const PERKESO_SOURCE = 'https://www.perkeso.gov.my/en/rate-of-contribution.html';

    public function up(): void
    {
        Schema::create('statutory_rates', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('scheme', 10)->index();
            $table->decimal('wage_from', 10, 2)->default(0);
            $table->decimal('wage_to', 10, 2)->nullable();
            $table->unsignedSmallInteger('band_width')->default(0);
            $table->decimal('employee_rate', 6, 3);
            $table->decimal('wage_ceiling', 10, 2)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('source_url', 255);
            $table->timestamps();
        });

        // Read on 31 December 2026: Third Schedule of the EPF Act (Part A), and the Act 4 and Act 800 contribution tables
        foreach ([
            ['epf', 0, 5000, 20, 11, null, '2025-10-01', self::EPF_SOURCE],
            ['epf', 5000, 20000, 100, 11, null, '2025-10-01', self::EPF_SOURCE],
            ['epf', 20000, null, 0, 11, null, '2025-10-01', self::EPF_SOURCE],
            ['socso', 0, null, 100, 0.5, 6000, '2024-10-01', self::PERKESO_SOURCE],
            ['eis', 0, null, 100, 0.2, 6000, '2024-10-01', self::PERKESO_SOURCE],
        ] as [$scheme, $from, $to, $band, $rate, $ceiling, $effective, $source]) {
            DB::table('statutory_rates')->insert([
                'scheme' => $scheme,
                'wage_from' => $from,
                'wage_to' => $to,
                'band_width' => $band,
                'employee_rate' => $rate,
                'wage_ceiling' => $ceiling,
                'effective_from' => $effective,
                'source_url' => $source,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('statutory_rates');
    }
};
