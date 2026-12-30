<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Base salary and allowance per demo employee: [new, previous]. A fresh database gets the new figures from DatabaseSeeder.
     *
     * @var array<string, array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}>
     */
    private array $salaries = [
        'EMP-001' => [[2800, 200], [3850, 350]],
        'EMP-002' => [[3200, 300], [4200, 400]],
        'EMP-003' => [[5800, 500], [7800, 800]],
        'EMP-004' => [[2600, 200], [3600, 300]],
        'EMP-005' => [[3400, 300], [4500, 450]],
        'EMP-006' => [[4800, 300], [6500, 500]],
        'EMP-007' => [[5000, 300], [6900, 550]],
        'EMP-008' => [[3800, 300], [5400, 400]],
        'EMP-009' => [[6200, 500], [8600, 750]],
        'EMP-010' => [[4500, 300], [6200, 600]],
        'EMP-011' => [[3000, 200], [4800, 400]],
        'EMP-012' => [[4200, 300], [5200, 450]],
    ];

    private const NEW_BANDS = 'Executive Band (RM 2,500–RM 4,000), Senior Specialist Band (RM 4,001–RM 5,500), Manager & Architect Band (RM 5,501–RM 7,000).';

    private const OLD_BANDS = 'Executive Band (RM 3,500–RM 5,500), Senior Specialist Band (RM 5,501–RM 7,500), Manager & Architect Band (RM 7,501–RM 10,500).';

    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'ot_exception_reason')) {
            Schema::table('employees', fn (Blueprint $table) => $table->string('ot_exception_reason', 160)->nullable()->after('ot_eligible'));
        }

        $this->applySalaries(0);
        $this->replaceBands(self::OLD_BANDS, self::NEW_BANDS);

        DB::table('employees')->update(['ot_eligible' => DB::raw('CASE WHEN base_salary_rm + allowance_rm <= 4000 THEN 1 ELSE 0 END')]);
    }

    public function down(): void
    {
        $this->applySalaries(1);
        $this->replaceBands(self::NEW_BANDS, self::OLD_BANDS);

        Schema::table('employees', fn (Blueprint $table) => $table->dropColumn('ot_exception_reason'));
    }

    private function applySalaries(int $version): void
    {
        foreach ($this->salaries as $code => $versions) {
            [$base, $allowance] = $versions[$version];
            DB::table('employees')->where('employee_code', $code)->update(['base_salary_rm' => $base, 'allowance_rm' => $allowance]);
        }
    }

    private function replaceBands(string $from, string $to): void
    {
        foreach (DB::table('policy_documents')->where('code', 'POL-COMP-01')->get() as $policy) {
            DB::table('policy_documents')->where('id', $policy->id)->update(['content' => str_replace($from, $to, $policy->content)]);
        }
    }
};
