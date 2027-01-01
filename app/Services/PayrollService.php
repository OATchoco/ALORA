<?php

namespace App\Services;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\StaffRequest;
use App\Models\StatutoryRate;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Works out the monthly pay with fixed formulas. The AI only starts a draft; it never calculates an amount.
 */
class PayrollService
{
    public const HEADERS = ['Code', 'Employee', 'Base (RM)', 'Allow + Encash', 'Overtime', 'Unpaid Days', 'EPF', 'SOCSO', 'EIS', 'Late Ded.', 'Net Draft (RM)'];

    /** Employment Act 1955, section 60I(1A): ordinary rate of pay = monthly rate of pay / 26. */
    private const ORP_DAYS = 26;

    private const NORMAL_HOURS_PER_DAY = 8;

    /** Section 60A(3)(a), normal working day. */
    private const OVERTIME_RATE = 1.5;

    /** Section 24(8): deductions may not exceed half of the wages earned in the month. */
    private const MAX_DEDUCTION_SHARE = 0.5;

    private const LATE_MINUTES_ALLOWED = 60;

    private const LEAVE_DAYS_KEPT = 14;

    public function __construct(private readonly WorkCalendarService $calendar, private readonly ActionRiskService $risk) {}

    /**
     * The draft that already counts for the month, waiting or approved.
     */
    public function existingBatch(Carbon $month): ?ActionRequest
    {
        $draft = PayrollDraft::where('period_lock', $month->format('Y-m'))->latest('id')->first();

        return $draft?->actionRequest()->withTrashed()->first();
    }

    /**
     * @param  array{value: float, basis: string}  $confidence
     *
     * @throws DomainException when the month cannot be calculated
     */
    public function createBatch(User $user, Carbon $month, array $confidence): ActionRequest
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $period = $start->format('Y-m');

        if ($start->isFuture()) {
            throw new DomainException("{$start->format('F Y')} has not started yet, so there is nothing to pay.");
        }

        $rates = $this->ratesFor($end);

        return DB::transaction(function () use ($user, $confidence, $start, $end, $period, $rates): ActionRequest {
            $employees = Employee::where('employment_status', '!=', 'inactive')
                ->whereDate('hired_at', '<=', $end->toDateString())
                ->orderBy('employee_code')
                ->get();

            $claims = $employees->mapWithKeys(fn (Employee $employee) => [$employee->id => $this->unpaidOvertime($employee, $end)]);
            $amounts = $employees->mapWithKeys(fn (Employee $employee) => [$employee->id => $this->calculate($employee, $start, $end, $claims[$employee->id], $rates)]);
            $adjustments = $amounts->sum(fn (array $pay) => $pay['overtime_rm'] + $pay['leave_encashment_rm'] + $pay['unpaid_days_rm'] + $pay['late_deduction_rm']);
            $fuzzy = $this->risk->assess($confidence, $this->risk->payrollImpact($employees->sum(fn (Employee $employee) => $employee->monthlyWages()), $adjustments), 'payroll');

            $batch = ActionRequest::create([
                'requested_by_user_id' => $user->id,
                'action_type' => 'payroll_draft',
                'title' => "Monthly Payroll Draft — {$period} ({$employees->count()} Employees)",
                'summary' => 'Base + allowance + approved overtime, less unpaid days, EPF, SOCSO, EIS and lateness. Income tax (PCB) is not included. No payment is made by ALORA.',
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'tier_label' => $fuzzy['tier_label'],
                'status' => $fuzzy['autonomy_tier'] === 3 ? 'pending_hitl' : 'pending_approval',
                'fuzzy_inputs' => $fuzzy['inputs'],
                'fuzzy_trace' => $fuzzy['fired_rules'],
                'payload' => [],
            ]);

            $drafts = $employees->map(function (Employee $employee) use ($batch, $period, $claims, $amounts): PayrollDraft {
                $draft = PayrollDraft::create([
                    'employee_id' => $employee->id,
                    'action_request_id' => $batch->id,
                    'pay_period' => $period,
                    'period_lock' => $period,
                    'status' => PayrollDraft::PENDING,
                    ...$amounts[$employee->id],
                ]);
                StaffRequest::whereKey($claims[$employee->id]->modelKeys())->update(['payroll_draft_id' => $draft->id]);

                return $draft->setRelation('employee', $employee);
            });

            $batch->update(['payload' => [
                'pay_period' => $period,
                'employee_count' => $drafts->count(),
                'total_net_rm' => round($drafts->sum(fn (PayrollDraft $draft) => (float) $draft->net_salary_rm), 2),
                'basis' => $fuzzy['basis'],
                'fuzzy' => $fuzzy,
                'headers' => self::HEADERS,
                'rows' => $drafts->map(fn (PayrollDraft $draft) => $this->row($draft))->all(),
            ]]);

            return $batch;
        });
    }

    public function approve(ActionRequest $batch, User $reviewer): void
    {
        PayrollDraft::where('action_request_id', $batch->id)->update([
            'status' => PayrollDraft::APPROVED,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * A rejected draft frees the month and its overtime claims, so that payroll can be drafted again.
     */
    public function reject(ActionRequest $batch, User $reviewer): void
    {
        $drafts = PayrollDraft::where('action_request_id', $batch->id);

        StaffRequest::whereIn('payroll_draft_id', (clone $drafts)->pluck('id'))->update(['payroll_draft_id' => null]);
        $drafts->update([
            'status' => PayrollDraft::REJECTED,
            'period_lock' => null,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Contributions on a full month of base salary and allowance, for the estimate each employee sees.
     *
     * @return array{epf: float, socso: float, eis: float}|null null when a rate is missing
     */
    public function monthlyContributions(Employee $employee, Carbon $month): ?array
    {
        try {
            $rates = $this->ratesFor($month->copy()->endOfMonth());

            return array_map(fn (Collection $schemeRates) => $this->contribution($schemeRates, $employee->monthlyWages()), $rates->all());
        } catch (DomainException) {
            return null;
        }
    }

    /**
     * @param  Collection<int, StaffRequest>  $claims
     * @param  Collection<string, Collection<int, StatutoryRate>>  $rates
     * @return array<string, float>
     */
    private function calculate(Employee $employee, Carbon $start, Carbon $end, Collection $claims, Collection $rates): array
    {
        $base = (float) $employee->base_salary_rm;
        $wages = $employee->monthlyWages();
        $hourlyRate = $wages / self::ORP_DAYS / self::NORMAL_HOURS_PER_DAY;

        $overtime = round($claims->sum(fn (StaffRequest $claim) => $claim->manual_ot_amount === null
            ? (float) $claim->overtime_hours * $hourlyRate * self::OVERTIME_RATE
            : (float) $claim->manual_ot_amount), 2);

        // Section 18A: an incomplete month is paid by calendar days
        $unpaidDays = $this->unpaidLeaveDays($employee, $start, $end) + max(0, (int) $start->diffInDays($employee->hired_at, false));
        $unpaid = round($wages / $start->daysInMonth * min($unpaidDays, $start->daysInMonth), 2);

        // The leave policy allows encashment at the end of the year only
        $encashment = $start->month === 12 ? round(max(0, $employee->annual_leave_balance - self::LEAVE_DAYS_KEPT) * $base / self::ORP_DAYS, 2) : 0.0;

        // Overtime is part of SOCSO and EIS wages, but not of EPF wages
        $epfWages = $wages + $encashment - $unpaid;
        $gross = round($epfWages + $overtime, 2);
        $epf = $this->contribution($rates['epf'], $epfWages);
        $socso = $this->contribution($rates['socso'], $gross);
        $eis = $this->contribution($rates['eis'], $gross);

        $lateMinutes = $this->lateMinutes($employee, $start, $end);
        $late = $lateMinutes >= self::LATE_MINUTES_ALLOWED ? round($lateMinutes / 60 * $hourlyRate, 2) : 0.0;
        $late = max(0.0, min($late, round($gross * self::MAX_DEDUCTION_SHARE - $epf - $socso - $eis, 2)));

        return [
            'base_salary_rm' => $base,
            'allowance_rm' => (float) $employee->allowance_rm,
            'leave_encashment_rm' => $encashment,
            'overtime_rm' => $overtime,
            'unpaid_days_rm' => $unpaid,
            'epf_deduction_rm' => $epf,
            'socso_deduction_rm' => $socso,
            'eis_deduction_rm' => $eis,
            'late_deduction_rm' => $late,
            'net_salary_rm' => round($gross - $epf - $socso - $eis - $late, 2),
        ];
    }

    /**
     * @return Collection<string, Collection<int, StatutoryRate>>
     */
    private function ratesFor(Carbon $date): Collection
    {
        $rates = StatutoryRate::effectiveOn($date)->get()->groupBy('scheme');
        $missing = array_diff_key(StatutoryRate::SCHEMES, $rates->all());

        if ($missing) {
            throw new DomainException('No statutory rate for '.implode(', ', $missing)." covers {$date->format('F Y')}. Add it under Statutory Rates first.");
        }

        return $rates;
    }

    /**
     * @param  Collection<int, StatutoryRate>  $rates
     */
    private function contribution(Collection $rates, float $wages): float
    {
        $wages = round($wages, 2);

        if ($wages <= 0) {
            return 0.0;
        }

        $rate = $rates->first(fn (StatutoryRate $rate) => $rate->covers($wages));

        if (! $rate) {
            throw new DomainException(StatutoryRate::SCHEMES[$rates->first()->scheme].' has no rate for wages of RM '.number_format($wages, 2).'. Add it under Statutory Rates first.');
        }

        return $rate->employeeShare($wages);
    }

    /**
     * Approved claims that no payroll has paid yet, including late approvals from earlier months.
     *
     * @return Collection<int, StaffRequest>
     */
    private function unpaidOvertime(Employee $employee, Carbon $end): Collection
    {
        return StaffRequest::where('employee_id', $employee->id)
            ->where('request_type', StaffRequest::TYPE_OVERTIME)
            ->where('status', StaffRequest::APPROVED)
            ->whereNull('payroll_draft_id')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->lockForUpdate()
            ->get();
    }

    private function unpaidLeaveDays(Employee $employee, Carbon $start, Carbon $end): int
    {
        return StaffRequest::where('employee_id', $employee->id)
            ->where('request_type', StaffRequest::TYPE_LEAVE)
            ->where('leave_category', 'unpaid')
            ->where('status', StaffRequest::APPROVED)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->sum(fn (StaffRequest $leave) => count($this->calendar->workingDates($employee, $leave->start_date->max($start), $leave->end_date->min($end))));
    }

    private function lateMinutes(Employee $employee, Carbon $start, Carbon $end): int
    {
        return (int) AttendanceLog::where('employee_id', $employee->id)
            ->where('status', 'late')
            ->whereDate('attendance_date', '>=', $start->toDateString())
            ->whereDate('attendance_date', '<=', $end->toDateString())
            ->sum('late_minutes');
    }

    /**
     * @return list<string>
     */
    private function row(PayrollDraft $draft): array
    {
        $money = fn (float $amount): string => 'RM '.number_format($amount, 2);
        $less = fn (float $amount): string => ($amount > 0 ? '-' : '').$money($amount);

        return [
            $draft->employee->employee_code,
            $draft->employee->full_name,
            $money((float) $draft->base_salary_rm),
            $money((float) $draft->allowance_rm + (float) $draft->leave_encashment_rm),
            $money((float) $draft->overtime_rm),
            $less((float) $draft->unpaid_days_rm),
            $less((float) $draft->epf_deduction_rm),
            $less((float) $draft->socso_deduction_rm),
            $less((float) $draft->eis_deduction_rm),
            $less((float) $draft->late_deduction_rm),
            $money((float) $draft->net_salary_rm),
        ];
    }
}
