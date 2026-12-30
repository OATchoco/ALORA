<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CLOSED_COMMENT = 'Closed automatically: calculated before the statutory rate table existed. Please draft this month again.';

    private const OLD_POLICY = 'minus EPF (11%), SOCSO (RM 19.75 simulated flat tier), and excessive lateness deductions.';

    private const NEW_POLICY = 'plus approved overtime, minus unpaid leave, EPF, SOCSO and EIS from the statutory rate table, and lateness of 60 minutes or more in the month. Leave encashment is paid in December only. Each employee has one payroll draft per month.';

    public function up(): void
    {
        Schema::table('payroll_drafts', function (Blueprint $table) {
            // Equal to pay_period while the draft counts, null once it is rejected or replaced
            $table->string('period_lock', 20)->nullable()->after('pay_period');
            $table->decimal('overtime_rm', 10, 2)->default(0)->after('leave_encashment_rm');
            $table->decimal('unpaid_days_rm', 10, 2)->default(0)->after('overtime_rm');
            $table->decimal('eis_deduction_rm', 10, 2)->default(0)->after('socso_deduction_rm');
            $table->unique(['employee_id', 'period_lock']);
        });

        Schema::table('staff_requests', function (Blueprint $table) {
            $table->foreignId('payroll_draft_id')->nullable()->after('manual_ot_amount')->constrained('payroll_drafts')->nullOnDelete();
        });

        Schema::table('employees', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('action_requests', fn (Blueprint $table) => $table->softDeletes());

        $this->closeOldDrafts();
        $this->lockApprovedDrafts();
        $this->replacePolicy(self::OLD_POLICY, self::NEW_POLICY);
    }

    /**
     * Drafts still waiting for approval used a flat SOCSO amount and had no EIS. Their figures are kept as history.
     */
    private function closeOldDrafts(): void
    {
        $pending = DB::table('action_requests')->where('action_type', 'payroll_draft')->where('status', 'pending_hitl')->pluck('id');

        DB::table('action_requests')->whereIn('id', $pending)->update([
            'status' => 'rejected',
            'review_comment' => self::CLOSED_COMMENT,
            'reviewed_at' => now(),
        ]);
        DB::table('payroll_drafts')->where('status', 'draft_pending_hitl')->update(['status' => 'rejected', 'reviewed_at' => now()]);
    }

    private function lockApprovedDrafts(): void
    {
        $latest = DB::table('payroll_drafts')->where('status', 'approved_ready')->groupBy('employee_id', 'pay_period')->selectRaw('MAX(id) as id')->pluck('id');

        DB::table('payroll_drafts')->whereIn('id', $latest)->update(['period_lock' => DB::raw('pay_period')]);
    }

    private function replacePolicy(string $from, string $to): void
    {
        foreach (DB::table('policy_documents')->where('code', 'POL-PAY-01')->get() as $policy) {
            DB::table('policy_documents')->where('id', $policy->id)->update(['content' => str_replace($from, $to, $policy->content)]);
        }
    }

    public function down(): void
    {
        $this->replacePolicy(self::NEW_POLICY, self::OLD_POLICY);

        Schema::table('action_requests', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('employees', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('staff_requests', fn (Blueprint $table) => $table->dropConstrainedForeignId('payroll_draft_id'));
        Schema::table('payroll_drafts', function (Blueprint $table) {
            // MySQL needs an index on employee_id for its foreign key before the unique one can go
            $table->index('employee_id');
            $table->dropUnique(['employee_id', 'period_lock']);
            $table->dropColumn(['period_lock', 'overtime_rm', 'unpaid_days_rm', 'eis_deduction_rm']);
        });
    }
};
