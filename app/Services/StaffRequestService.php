<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffRequestService
{
    private const MAX_WORK_HOURS_PER_DAY = 12;

    private const OVERTIME_CLAIM_WINDOW_DAYS = 31;

    private const SICK_LEAVE_BACKDATE_DAYS = 7;

    private const MINIMUM_COVERAGE_PCT = 60;

    public function __construct(
        private readonly WorkCalendarService $calendar,
        private readonly WorkflowMailService $mailer,
        private readonly TelegramService $telegram,
        private readonly ScheduleComplianceService $compliance
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data, string $channel = 'gui', ?string $prompt = null): StaffRequest
    {
        $employee = $this->employeeFor($user);

        $staffRequest = DB::transaction(function () use ($user, $employee, $data, $channel, $prompt): StaffRequest {
            Employee::whereKey($employee->id)->lockForUpdate()->first();

            $staffRequest = StaffRequest::create([
                ...$this->validated($employee, $data),
                'employee_id' => $employee->id,
                'input_channel' => $channel,
                'status' => $this->firstStatus($user, $employee),
            ]);

            $this->audit($user, $staffRequest, 'submitted', 'pending', "{$employee->full_name} submitted {$staffRequest->typeLabel()} for {$staffRequest->periodLabel()}.", $prompt);

            return $staffRequest;
        });

        $this->notifyApprovers($staffRequest);

        return $staffRequest;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, StaffRequest $staffRequest, array $data): StaffRequest
    {
        return DB::transaction(function () use ($user, $staffRequest, $data): StaffRequest {
            $locked = $this->lockEditable($user, $staffRequest);
            $locked->update($this->validated($locked->employee, [...$data, 'request_type' => $locked->request_type], $locked));
            $this->audit($user, $locked, 'updated', 'pending', "{$locked->employee->full_name} edited {$locked->typeLabel()} before review.");

            return $locked;
        });
    }

    public function cancel(User $user, StaffRequest $staffRequest): void
    {
        DB::transaction(function () use ($user, $staffRequest): void {
            $locked = $this->lockEditable($user, $staffRequest);
            $locked->update(['status' => StaffRequest::CANCELLED]);
            $this->audit($user, $locked, 'cancelled', 'cancelled', "{$locked->employee->full_name} cancelled {$locked->typeLabel()}.");
        });

        $this->closeReviewAlerts($staffRequest);
    }

    /**
     * A Manager's approval of overtime on a rest day or public holiday, or above 104 hours in a month, is handed to HR Admin,
     * who must enter the amount before the claim becomes approved.
     */
    public function approve(User $reviewer, StaffRequest $staffRequest, ?string $notes = null, ?float $manualOtAmount = null): StaffRequest
    {
        $decided = DB::transaction(function () use ($reviewer, $staffRequest, $notes, $manualOtAmount): StaffRequest {
            $locked = $this->lockReviewable($reviewer, $staffRequest);
            $isSpecialOvertime = $locked->needsHrCalculation();

            if ($isSpecialOvertime && $locked->status === StaffRequest::PENDING_MANAGER) {
                $locked->update($this->decision($reviewer, StaffRequest::ESCALATED_HR, $notes));
                $this->audit($reviewer, $locked, 'escalated', 'pending', "{$reviewer->name} verified the claim. Rest day, public holiday or above-104-hour overtime needs an HR Admin calculation.");

                return $locked;
            }

            if ($isSpecialOvertime && ! ($manualOtAmount > 0)) {
                $this->fail('manual_ot_amount', 'Enter the calculated overtime amount (RM) before approving a rest day, public holiday or above-104-hour claim.');
            }

            match ($locked->request_type) {
                StaffRequest::TYPE_LEAVE => $this->applyLeave($locked),
                StaffRequest::TYPE_SHIFT_SWAP => $this->applySwap($locked),
                default => null,
            };

            $locked->update([
                ...$this->decision($reviewer, StaffRequest::APPROVED, $notes),
                'manual_ot_amount' => $isSpecialOvertime ? $manualOtAmount : null,
            ]);
            $this->audit($reviewer, $locked, 'approved', 'approved', "{$reviewer->name} approved {$locked->typeLabel()} for {$locked->employee->full_name} ({$locked->periodLabel()}).");

            return $locked;
        });

        $this->closeReviewAlerts($decided);
        $decided->status === StaffRequest::ESCALATED_HR
            ? $this->notifyApprovers($decided)
            : $this->notifyDecision($decided, $reviewer);

        return $decided;
    }

    public function reject(User $reviewer, StaffRequest $staffRequest, ?string $notes = null): StaffRequest
    {
        $decided = DB::transaction(function () use ($reviewer, $staffRequest, $notes): StaffRequest {
            $locked = $this->lockReviewable($reviewer, $staffRequest);
            $locked->update($this->decision($reviewer, StaffRequest::REJECTED, $notes));
            $this->audit($reviewer, $locked, 'rejected', 'rejected', "{$reviewer->name} rejected {$locked->typeLabel()} for {$locked->employee->full_name}.".($notes ? " Reason: {$notes}" : ''));

            return $locked;
        });

        $this->closeReviewAlerts($decided);
        $this->notifyDecision($decided, $reviewer);

        return $decided;
    }

    /**
     * Check the business rules and return the columns to store.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validated(Employee $employee, array $data, ?StaffRequest $current = null): array
    {
        return match ($data['request_type']) {
            StaffRequest::TYPE_LEAVE => $this->validatedLeave($employee, $data, $current),
            StaffRequest::TYPE_SHIFT_SWAP => $this->validatedSwap($employee, $data, $current),
            StaffRequest::TYPE_OVERTIME => $this->validatedOvertime($employee, $data, $current),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatedLeave(Employee $employee, array $data, ?StaffRequest $current): array
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'] ?? $data['start_date'])->startOfDay();
        $category = $data['leave_category'];
        $earliest = $category === 'sick' ? today()->subDays(self::SICK_LEAVE_BACKDATE_DAYS) : today();

        if ($start->lt($earliest)) {
            $this->fail('start_date', $category === 'sick'
                ? 'Sick leave can be backdated by '.self::SICK_LEAVE_BACKDATE_DAYS.' days at most.'
                : 'Annual and unpaid leave cannot start in the past ('.$start->format('d M Y').').');
        }

        if ($end->lt($start)) {
            $this->fail('end_date', 'The end date must be the same as or after the start date.');
        }

        if ($start->diffInDays($end) > 60) {
            $this->fail('end_date', 'One request can cover 60 days at most.');
        }

        $overlap = StaffRequest::where('employee_id', $employee->id)
            ->where('request_type', StaffRequest::TYPE_LEAVE)
            ->whereIn('status', [...StaffRequest::OPEN_STATUSES, StaffRequest::APPROVED])
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->first();

        if ($overlap) {
            $this->fail('start_date', "These dates overlap with {$overlap->reference()} ({$overlap->periodLabel()}, {$overlap->statusLabel()}).");
        }

        $dates = $this->calendar->workingDates($employee, $start, $end);

        if ($dates === []) {
            $this->fail('start_date', 'You are not due to work on these dates, so no leave is needed.');
        }

        $this->ensureLeaveDatesAreFree($employee, $dates);

        $checks = [];
        $balanceColumn = $this->balanceColumn($category);

        if ($balanceColumn) {
            $balance = (int) $employee->fresh()->{$balanceColumn};
            $reserved = $this->reservedLeaveDays($employee, $category, $current);

            if (count($dates) > $balance - $reserved) {
                $this->fail('start_date', 'Not enough leave: '.count($dates)." working day(s) requested, {$balance} left".($reserved ? " and {$reserved} already waiting for approval." : '.'));
            }

            $checks[] = $this->check('Leave balance', count($dates)." day(s) requested, {$balance} available", true);
        } else {
            $checks[] = $this->check('Leave balance', count($dates).' unpaid day(s), no balance used', true);
        }

        $checks[] = $this->attendanceCheck($employee);
        $checks[] = $this->coverageCheck($employee, $dates);

        return [
            'request_type' => StaffRequest::TYPE_LEAVE,
            'leave_category' => $category,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'reason' => $data['reason'],
            'checks' => $checks,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatedSwap(Employee $employee, array $data, ?StaffRequest $current): array
    {
        $own = Shift::with('employee')->find($data['target_shift_id']);
        $other = Shift::with('employee')->find($data['swap_with_shift_id']);

        $this->ensureSwappable($employee, $own, $other);

        $shiftIds = [$own->id, $other->id];
        $duplicate = StaffRequest::where('request_type', StaffRequest::TYPE_SHIFT_SWAP)
            ->whereIn('status', StaffRequest::OPEN_STATUSES)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->where(fn ($q) => $q->whereIn('target_shift_id', $shiftIds)->orWhereIn('swap_with_shift_id', $shiftIds))
            ->exists();

        if ($duplicate) {
            $this->fail('target_shift_id', 'One of these shifts is already part of another pending swap.');
        }

        return [
            'request_type' => StaffRequest::TYPE_SHIFT_SWAP,
            'start_date' => $own->shift_date->min($other->shift_date)->toDateString(),
            'end_date' => $own->shift_date->max($other->shift_date)->toDateString(),
            'target_shift_id' => $own->id,
            'swap_with_employee_id' => $other->employee_id,
            'swap_with_shift_id' => $other->id,
            'reason' => $data['reason'],
            'checks' => [
                $this->check('Shift given up', $this->shiftLabel($own), true),
                $this->check('Shift taken', $this->shiftLabel($other)." ({$other->employee->full_name})", true),
                $this->check('Shift overlap', 'No double shift or approved leave for either employee', true),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatedOvertime(Employee $employee, array $data, ?StaffRequest $current): array
    {
        $date = Carbon::parse($data['start_date'])->startOfDay();
        $hours = (float) $data['overtime_hours'];

        if (! $employee->fresh()->ot_eligible) {
            $this->fail('overtime_hours', 'You are not eligible for overtime pay because your monthly wages are above RM '.number_format(Employee::OT_WAGE_LIMIT_RM).'. Please contact HR Admin if your contract says otherwise.');
        }

        if ($date->isFuture() || $date->lt(today()->subDays(self::OVERTIME_CLAIM_WINDOW_DAYS))) {
            $this->fail('start_date', 'Overtime must be claimed after the work is done and within '.self::OVERTIME_CLAIM_WINDOW_DAYS.' days.');
        }

        $claims = StaffRequest::where('employee_id', $employee->id)
            ->where('request_type', StaffRequest::TYPE_OVERTIME)
            ->whereIn('status', [...StaffRequest::OPEN_STATUSES, StaffRequest::APPROVED])
            ->when($current, fn ($q) => $q->whereKeyNot($current->id));

        if ((clone $claims)->whereDate('start_date', $date->toDateString())->exists()) {
            $this->fail('start_date', 'You already have an overtime claim for '.$date->format('d M Y').'.');
        }

        $log = AttendanceLog::where('employee_id', $employee->id)->whereDate('attendance_date', $date->toDateString())->first();

        if ($log?->status === 'on_leave') {
            $this->fail('start_date', 'You were on leave on '.$date->format('d M Y').'.');
        }

        $dayType = $this->calendar->dayType($employee, $date);
        $shift = $this->calendar->shiftOn($employee, $date);
        $normalHours = $dayType === 'normal' && $shift ? $shift->netHours() : 0.0;

        if ($normalHours + $hours > self::MAX_WORK_HOURS_PER_DAY) {
            $this->fail('overtime_hours', 'Shift and overtime together cannot be more than '.self::MAX_WORK_HOURS_PER_DAY.' hours in one day.');
        }

        $monthHours = (float) (clone $claims)
            ->whereDate('start_date', '>=', $date->copy()->startOfMonth()->toDateString())
            ->whereDate('start_date', '<=', $date->copy()->endOfMonth()->toDateString())
            ->sum('overtime_hours');

        return [
            'request_type' => StaffRequest::TYPE_OVERTIME,
            'start_date' => $date->toDateString(),
            'end_date' => $date->toDateString(),
            'overtime_hours' => $hours,
            'day_type' => $dayType,
            'reason' => $data['reason'],
            'checks' => [
                $this->check('Day type', str_replace('_', ' ', $dayType), $dayType === 'normal'),
                $this->check('Attendance record', $log?->actual_in
                    ? 'In '.substr($log->actual_in, 0, 5).', out '.($log->actual_out ? substr($log->actual_out, 0, 5) : 'not recorded')
                    : 'No clock-in found for this date', (bool) $log?->actual_out),
                $this->check('Overtime this month', ($monthHours + $hours).' of '.StaffRequest::MAX_OVERTIME_HOURS_PER_MONTH.' hours', $monthHours + $hours <= StaffRequest::MAX_OVERTIME_HOURS_PER_MONTH),
            ],
        ];
    }

    private function applyLeave(StaffRequest $staffRequest): void
    {
        $employee = Employee::with('department')->lockForUpdate()->find($staffRequest->employee_id);
        $dates = $this->calendar->workingDates($employee, $staffRequest->start_date, $staffRequest->end_date);
        $balanceColumn = $this->balanceColumn((string) $staffRequest->leave_category);

        $this->ensureLeaveDatesAreFree($employee, $dates);

        if ($balanceColumn) {
            if ($employee->{$balanceColumn} < count($dates)) {
                $this->fail('status', "{$employee->full_name} has only {$employee->{$balanceColumn}} day(s) left, but this request needs ".count($dates).'.');
            }

            $employee->decrement($balanceColumn, count($dates));
        }

        foreach ($dates as $date) {
            $shift = $this->calendar->shiftOn($employee, Carbon::parse($date));
            $log = AttendanceLog::where('employee_id', $employee->id)->whereDate('attendance_date', $date)->first()
                ?? new AttendanceLog(['employee_id' => $employee->id, 'attendance_date' => $date]);

            $log->fill([
                'scheduled_in' => $shift?->start_time ?? '08:00:00',
                'actual_in' => null,
                'actual_out' => null,
                'late_minutes' => 0,
                'status' => 'on_leave',
                'remarks' => "Approved {$staffRequest->typeLabel()} ({$staffRequest->reference()})",
            ])->save();

            if ($shift) {
                $shift->update(['status' => 'cancelled']);
                $this->rebalanceAutoShifts($employee, $date);
            }
        }
    }

    /**
     * Alternate morning and afternoon among the remaining auto-scheduled shifts.
     * Manual and swapped shifts are never touched.
     */
    private function rebalanceAutoShifts(Employee $employee, string $date): void
    {
        Shift::where('department_id', $employee->department_id)
            ->whereDate('shift_date', $date)
            ->where('auto_generated', true)
            ->where('status', 'scheduled')
            ->where('is_rest_day', false)
            ->orderBy('employee_id')
            ->get()
            ->each(fn (Shift $shift, int $index) => $shift->update($index % 2 === 0
                ? ['shift_type' => 'morning', 'start_time' => '08:00:00', 'end_time' => '17:00:00']
                : ['shift_type' => 'afternoon', 'start_time' => '13:00:00', 'end_time' => '22:00:00']));
    }

    private function applySwap(StaffRequest $staffRequest): void
    {
        $shifts = Shift::with('employee')
            ->whereIn('id', [$staffRequest->target_shift_id, $staffRequest->swap_with_shift_id])
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $own = $shifts->get($staffRequest->target_shift_id);
        $other = $shifts->get($staffRequest->swap_with_shift_id);

        $this->ensureSwappable($staffRequest->employee, $own, $other);

        if ($other->employee_id !== $staffRequest->swap_with_employee_id) {
            $this->fail('status', 'The colleague\'s shift has changed since this request was made. Please reject it and ask for a new one.');
        }

        $own->update(['employee_id' => $staffRequest->swap_with_employee_id, 'status' => 'swapped']);
        $other->update(['employee_id' => $staffRequest->employee_id, 'status' => 'swapped']);
    }

    private function ensureSwappable(Employee $employee, ?Shift $own, ?Shift $other): void
    {
        if (! $own || $own->employee_id !== $employee->id) {
            $this->fail('target_shift_id', 'Choose one of your own shifts.');
        }

        if (! $other || $other->employee_id === $employee->id || $other->employee?->department_id !== $employee->department_id) {
            $this->fail('swap_with_shift_id', 'Choose a shift that belongs to a colleague in your department.');
        }

        foreach (['target_shift_id' => $own, 'swap_with_shift_id' => $other] as $field => $shift) {
            if (! $shift->shift_date->isFuture() || $shift->is_rest_day || ! in_array($shift->status, ['scheduled', 'swapped'], true)) {
                $this->fail($field, 'Only upcoming scheduled shifts can be swapped.');
            }
        }

        $this->ensureFreeOn($employee, $other->shift_date, $own->id);
        $this->ensureFreeOn($other->employee, $own->shift_date, $other->id);

        foreach ([[$employee, $own, $other], [$other->employee, $other, $own]] as [$worker, $given, $taken]) {
            if ($violations = $this->compliance->violations($worker, $taken->shift_date, [$given->id, $taken->id], $taken)) {
                $this->fail('swap_with_shift_id', 'This swap is blocked. '.implode(' ', $violations));
            }
        }
    }

    private function ensureFreeOn(Employee $employee, Carbon $date, int $ignoreShiftId): void
    {
        $hasShift = Shift::where('employee_id', $employee->id)
            ->whereKeyNot($ignoreShiftId)
            ->whereDate('shift_date', $date->toDateString())
            ->where('status', '!=', 'cancelled')
            ->exists();
        $onLeave = AttendanceLog::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $date->toDateString())
            ->where('status', 'on_leave')
            ->exists();

        if ($hasShift || $onLeave) {
            $this->fail('swap_with_shift_id', "{$employee->full_name} already has ".($onLeave ? 'approved leave' : 'another shift').' on '.$date->format('d M Y').'.');
        }
    }

    /**
     * @param  list<string>  $dates
     */
    private function ensureLeaveDatesAreFree(Employee $employee, array $dates): void
    {
        $taken = AttendanceLog::where('employee_id', $employee->id)
            ->where(fn ($q) => $q->where('status', 'on_leave')->orWhereNotNull('actual_in'))
            ->get()
            ->first(fn (AttendanceLog $log) => in_array($log->attendance_date->toDateString(), $dates, true));

        if ($taken) {
            $this->fail('start_date', $taken->attendance_date->format('d M Y').' already has '.($taken->status === 'on_leave' ? 'approved leave.' : 'a clock-in record.'));
        }
    }

    private function reservedLeaveDays(Employee $employee, string $category, ?StaffRequest $current): int
    {
        return StaffRequest::where('employee_id', $employee->id)
            ->where('request_type', StaffRequest::TYPE_LEAVE)
            ->where('leave_category', $category)
            ->whereIn('status', StaffRequest::OPEN_STATUSES)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->get()
            ->sum(fn (StaffRequest $r) => count($this->calendar->workingDates($employee, $r->start_date, $r->end_date)));
    }

    private function balanceColumn(string $category): ?string
    {
        return match ($category) {
            'annual' => 'annual_leave_balance',
            'sick' => 'medical_leave_balance',
            default => null,
        };
    }

    /**
     * @return array{label: string, value: string, ok: bool}
     */
    private function attendanceCheck(Employee $employee): array
    {
        $late = AttendanceLog::where('employee_id', $employee->id)
            ->where('status', 'late')
            ->whereDate('attendance_date', '>=', today()->subDays(30)->toDateString());
        $count = (clone $late)->count();

        return $this->check('Lateness in the last 30 days', "{$count} time(s), ".(int) $late->sum('late_minutes').' minutes', $count < 3);
    }

    /**
     * @param  list<string>  $dates
     * @return array{label: string, value: string, ok: bool}
     */
    private function coverageCheck(Employee $employee, array $dates): array
    {
        $team = Employee::where('department_id', $employee->department_id)->where('employment_status', '!=', 'inactive')->pluck('id');
        $lowest = collect($dates)->map(fn (string $date) => $team->count() - 1 - AttendanceLog::whereIn('employee_id', $team)
            ->where('employee_id', '!=', $employee->id)
            ->whereDate('attendance_date', $date)
            ->where('status', 'on_leave')
            ->count())->min();
        $percent = $team->count() > 0 ? (int) round($lowest / $team->count() * 100) : 0;

        return $this->check('Team coverage', "{$lowest} of {$team->count()} staff left ({$percent}%)", $percent >= self::MINIMUM_COVERAGE_PCT);
    }

    /**
     * @return array{label: string, value: string, ok: bool}
     */
    private function check(string $label, string $value, bool $ok): array
    {
        return ['label' => $label, 'value' => $value, 'ok' => $ok];
    }

    private function shiftLabel(Shift $shift): string
    {
        return $shift->shift_date->format('D, d M Y').' '.substr($shift->start_time, 0, 5).'-'.substr($shift->end_time, 0, 5);
    }

    private function employeeFor(User $user): Employee
    {
        $employee = $user->employee()->with('department')->first();

        if (! $employee) {
            $this->fail('request_type', 'Your account is not linked to an employee profile. Please contact HR Admin.');
        }

        return $employee;
    }

    /**
     * Staff go to their department's Manager first. Everyone else, and teams without a Manager, go to HR Admin.
     */
    private function firstStatus(User $user, Employee $employee): string
    {
        $managerUserId = $employee->department->manager_user_id;

        return $user->isStaff() && $managerUserId && $managerUserId !== $user->id
            ? StaffRequest::PENDING_MANAGER
            : StaffRequest::PENDING_HR;
    }

    /**
     * @return array<string, mixed>
     */
    private function decision(User $reviewer, string $status, ?string $notes): array
    {
        return [
            'status' => $status,
            'reviewer_id' => $reviewer->employee?->id,
            'review_notes' => $notes,
            'reviewed_at' => now(),
        ];
    }

    private function lockReviewable(User $reviewer, StaffRequest $staffRequest): StaffRequest
    {
        $locked = StaffRequest::with('employee.department')->lockForUpdate()->findOrFail($staffRequest->id);

        if (! in_array($locked->status, StaffRequest::OPEN_STATUSES, true)) {
            $this->fail('status', "{$locked->reference()} is already {$locked->statusLabel()}.");
        }

        abort_unless($locked->isReviewableBy($reviewer), 403, 'You are not the approver for this request.');

        return $locked;
    }

    private function lockEditable(User $user, StaffRequest $staffRequest): StaffRequest
    {
        $locked = StaffRequest::with('employee.department')->lockForUpdate()->findOrFail($staffRequest->id);
        abort_unless($user->employee?->id === $locked->employee_id, 403, 'You can only change your own requests.');

        if (! $locked->isEditableBy($user)) {
            $this->fail('status', "{$locked->reference()} is {$locked->statusLabel()} and can no longer be changed.");
        }

        return $locked;
    }

    /**
     * @return Collection<int, User>
     */
    private function approvers(StaffRequest $staffRequest): Collection
    {
        return User::with('employee')->whereIn('role', [User::ROLE_MANAGER, User::ROLE_HR_ADMIN])->get()
            ->filter(fn (User $user) => $staffRequest->isReviewableBy($user))
            ->values();
    }

    private function notifyApprovers(StaffRequest $staffRequest): void
    {
        $staffRequest->load(['employee.department', 'swapWithEmployee']);
        $approvers = $this->approvers($staffRequest);

        foreach ($approvers as $approver) {
            $this->notify($approver, $staffRequest, 'request_submitted', "{$staffRequest->typeLabel()}: {$staffRequest->employee->full_name}", "{$staffRequest->reference()} · {$staffRequest->detailLabel()} · {$staffRequest->reason}");
        }

        $this->sendMail($staffRequest, $approvers->pluck('name')->join(', ') ?: 'HR Admin', $staffRequest->statusLabel(), 'A request is waiting for your decision.');
    }

    private function notifyDecision(StaffRequest $staffRequest, User $reviewer): void
    {
        $staffRequest->load(['employee.user', 'swapWithEmployee.user']);
        $message = "{$staffRequest->reference()} · {$staffRequest->detailLabel()} · decided by {$reviewer->name}".($staffRequest->review_notes ? ". Note: {$staffRequest->review_notes}" : '');
        $people = [$staffRequest->employee->user];

        if ($staffRequest->status === StaffRequest::APPROVED) {
            $people[] = $staffRequest->swapWithEmployee?->user;
        }

        foreach (array_filter($people) as $person) {
            $this->notify($person, $staffRequest, 'request_'.$staffRequest->status, "{$staffRequest->typeLabel()} {$staffRequest->statusLabel()}", $message);
        }

        $this->sendMail($staffRequest, $staffRequest->employee->full_name, $staffRequest->statusLabel(), "Your request was {$staffRequest->status} by {$reviewer->name}.");
    }

    private function notify(User $user, StaffRequest $staffRequest, string $type, string $title, string $message): void
    {
        AppNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => mb_substr($title, 0, 160),
            'message' => $message,
            'action_url' => $this->url($staffRequest),
            'metadata' => ['staff_request_id' => $staffRequest->id],
        ]);

        // The reason can be private, such as an illness, so it is not sent outside ALORA
        $this->telegram->send($user, $title, "{$staffRequest->reference()} · {$staffRequest->detailLabel()} · {$staffRequest->periodLabel()}", route('requests.show', $staffRequest));
    }

    private function closeReviewAlerts(StaffRequest $staffRequest): void
    {
        AppNotification::where('type', 'request_submitted')
            ->where('is_read', false)
            ->where('action_url', $this->url($staffRequest))
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    private function url(StaffRequest $staffRequest): string
    {
        return route('requests.show', $staffRequest, false);
    }

    private function sendMail(StaffRequest $staffRequest, string $recipientName, string $badge, string $intro): void
    {
        $this->mailer->dispatchWorkflowEmail(
            recipientEmail: (string) config('mail.alora_notify_email'),
            recipientName: mb_substr($recipientName, 0, 120),
            subject: mb_substr("[ALORA HR] {$staffRequest->typeLabel()} {$staffRequest->reference()}: {$staffRequest->statusLabel()}", 0, 200),
            emailData: [
                'badge' => $badge,
                'eyebrow' => 'STAFF REQUEST',
                'headline' => "{$staffRequest->typeLabel()} · {$staffRequest->employee->full_name}",
                'greeting' => "Dear {$recipientName},",
                'intro' => $intro,
                'details' => array_filter([
                    'Request' => $staffRequest->reference(),
                    'Date' => $staffRequest->periodLabel(),
                    'Details' => $staffRequest->detailLabel(),
                    'Reason' => $staffRequest->reason,
                    'Review Notes' => $staffRequest->review_notes,
                ]),
                'aiBrief' => collect($staffRequest->checks ?? [])->pluck('value', 'label')->all(),
                'ctaUrl' => route('requests.show', $staffRequest),
                'ctaLabel' => 'Open Request in ALORA',
            ],
            staffRequestId: $staffRequest->id
        );
    }

    private function audit(User $user, StaffRequest $staffRequest, string $event, string $status, string $details, ?string $prompt = null): void
    {
        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => "staff_request_{$event}",
            'user_role' => $user->role,
            'intent' => $staffRequest->request_type,
            'rbac_scope_checked' => in_array($event, ['submitted', 'updated', 'cancelled'], true) ? 'self_service (own request)' : 'assigned approver',
            'status' => $status,
            'prompt_text' => $prompt,
            'details' => "{$staffRequest->reference()}: {$details}",
            'metadata' => ['staff_request_id' => $staffRequest->id, 'input_channel' => $staffRequest->input_channel],
        ]);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
