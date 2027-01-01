<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\AloraAgentService;
use App\Services\ScheduleComplianceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $thisWeekStart = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $nextWeekStart = $thisWeekStart->copy()->addWeek();

        $weekParam = $request->string('week')->toString();
        if ($weekParam === 'next') {
            $weekStart = $nextWeekStart->copy();
        } elseif ($weekParam !== '') {
            try {
                $weekStart = Carbon::parse($weekParam)->startOfWeek(Carbon::MONDAY);
            } catch (\Throwable) {
                $weekStart = $thisWeekStart->copy();
            }
        } else {
            $weekStart = $thisWeekStart->copy();
        }

        $weekEnd = $weekStart->copy()->addDays(6);
        $todayStr = Carbon::now()->toDateString();

        $weekStatus = match (true) {
            $weekStart->equalTo($thisWeekStart) => 'Current Week',
            $weekStart->gt($thisWeekStart) => 'Upcoming Week',
            default => 'Past Week',
        };

        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->copy()->addDays($i);
            $weekDays[] = [
                'date' => $d->toDateString(),
                'day' => strtoupper($d->format('D')),
                'short' => $d->format('d-M'),
                'is_today' => $d->toDateString() === $todayStr,
                'is_weekend' => $d->isWeekend(),
            ];
        }

        $selectedDeptId = $request->filled('department_id') ? $request->integer('department_id') : null;

        // Departments ordered with Operations first (primary shift team)
        $user = $request->user();
        $deptQuery = Department::with(['employees' => fn ($q) => $q->visibleTo($user)->orderBy('employee_code')])
            ->whereHas('employees', fn ($q) => $q->visibleTo($user))
            ->orderByRaw("CASE WHEN code = 'OPS' THEN 0 WHEN code = 'ENG' THEN 1 ELSE 2 END")
            ->orderBy('name');

        if ($selectedDeptId) {
            $deptQuery->where('id', $selectedDeptId);
        }

        $rosterDepartments = $deptQuery->get();

        // Fetch active (non-cancelled) shifts for the selected 7-day window
        $weekShiftsQuery = Shift::with(['employee', 'department'])
            ->visibleTo($user)
            ->whereBetween('shift_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->where('status', '!=', 'cancelled');

        if ($selectedDeptId) {
            $weekShiftsQuery->where('department_id', $selectedDeptId);
        }

        if ($request->filled('shift_type')) {
            $weekShiftsQuery->where('shift_type', $request->string('shift_type')->toString());
        }

        $weekShifts = $weekShiftsQuery->orderBy('start_time')->get();

        // Build lookup matrix: $shiftGrid[employee_id][YYYY-MM-DD] = ['shift' => Shift, 'hours' => float, 'label' => string]
        $shiftGrid = [];
        $employeeHours = [];
        $dailyTotalHours = array_fill_keys(array_column($weekDays, 'date'), 0.0);
        $dailyHeadcount = array_fill_keys(array_column($weekDays, 'date'), 0);

        foreach ($weekShifts as $s) {
            $dKey = $s->shift_date->toDateString();
            $hours = $s->netHours();
            $label = $s->is_rest_day ? 'Rest' : $this->formatCompactRange($s->start_time, $s->end_time);

            $shiftGrid[$s->employee_id][$dKey] = [
                'shift' => $s,
                'hours' => $hours,
                'label' => $label,
            ];

            $employeeHours[$s->employee_id] = ($employeeHours[$s->employee_id] ?? 0.0) + $hours;
            if (isset($dailyTotalHours[$dKey])) {
                $dailyTotalHours[$dKey] += $hours;
                $dailyHeadcount[$dKey] += $s->is_rest_day ? 0 : 1;
            }
        }

        // Overlay approved/recorded leave days from attendance_logs (status = 'on_leave')
        $leaveLogs = AttendanceLog::whereBetween('attendance_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->where('status', 'on_leave')
            ->get();

        $leaveGrid = [];
        foreach ($leaveLogs as $log) {
            $leaveGrid[$log->employee_id][$log->attendance_date->toDateString()] = $log;
        }

        $thisWeekCount = Shift::visibleTo($user)->whereBetween('shift_date', [
            $thisWeekStart->toDateString(),
            $thisWeekStart->copy()->addDays(6)->toDateString(),
        ])->count();

        $nextWeekCount = Shift::visibleTo($user)->whereBetween('shift_date', [
            $nextWeekStart->toDateString(),
            $nextWeekStart->copy()->addDays(6)->toDateString(),
        ])->count();

        // Paginated CRUD list table (for HR Admin management)
        $listQuery = Shift::with(['employee', 'department', 'createdBy'])
            ->visibleTo($user)
            ->orderByDesc('shift_date')
            ->orderBy('start_time');

        if ($selectedDeptId) {
            $listQuery->where('department_id', $selectedDeptId);
        }
        if ($request->filled('shift_type')) {
            $listQuery->where('shift_type', $request->string('shift_type')->toString());
        }
        if ($request->filled('shift_date')) {
            $listQuery->whereDate('shift_date', $request->string('shift_date')->toString());
        }

        return view('shifts.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'weekStatus' => $weekStatus,
            'weekDays' => $weekDays,
            'thisWeekStart' => $thisWeekStart->toDateString(),
            'nextWeekStart' => $nextWeekStart->toDateString(),
            'prevWeekStart' => $weekStart->copy()->subWeek()->toDateString(),
            'followingWeekStart' => $weekStart->copy()->addWeek()->toDateString(),
            'thisWeekCount' => $thisWeekCount,
            'nextWeekCount' => $nextWeekCount,
            'rosterDepartments' => $rosterDepartments,
            'shiftGrid' => $shiftGrid,
            'leaveGrid' => $leaveGrid,
            'employeeHours' => $employeeHours,
            'dailyTotalHours' => $dailyTotalHours,
            'dailyHeadcount' => $dailyHeadcount,
            'weeklyGrandTotalHours' => array_sum($dailyTotalHours),
            'shifts' => $listQuery->paginate(12)->withQueryString(),
            'departments' => Department::whereHas('employees', fn ($q) => $q->visibleTo($user))->orderBy('name')->get(),
            'filters' => $request->only(['department_id', 'shift_type', 'shift_date', 'week']),
            'currentEmployeeId' => $request->user()->employee?->id,
        ]);
    }

    public function show(Request $request, Shift $shift): View
    {
        abort_unless(Shift::whereKey($shift->id)->visibleTo($request->user())->exists(), 403, 'This shift is not in your team.');

        $shift->load(['employee', 'department', 'createdBy']);

        return view('shifts.show', [
            'shift' => $shift,
        ]);
    }

    private function formatCompactRange(string $startTime, string $endTime): string
    {
        $fmt = static function (string $t): string {
            [$h, $m] = explode(':', $t);
            $hInt = (int) $h;

            return $m === '00' ? (string) $hInt : "{$hInt}:{$m}";
        };

        return $fmt($startTime).'–'.$fmt($endTime);
    }

    public function create(): View
    {
        return view('shifts.form', [
            'shift' => new Shift([
                'shift_date' => now()->addDay()->toDateString(),
                'shift_type' => 'morning',
                'start_time' => '08:00',
                'end_time' => '17:00',
                'break_minutes' => 60,
                'status' => 'scheduled',
            ]),
            'employees' => Employee::with('department')->orderBy('full_name')->get(),
            'isEdit' => false,
        ]);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException when the shift breaks an Employment Act limit
     */
    private function validatedShift(Request $request, ?Shift $current = null): array
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'shift_date' => ['required', 'date'],
            'shift_type' => ['required', Rule::in(['morning', 'afternoon', 'night'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'status' => ['required', Rule::in(['scheduled', 'swapped', 'completed', 'cancelled'])],
            'is_rest_day' => ['sometimes', 'boolean'],
        ]);
        $validated['start_time'] .= ':00';
        $validated['end_time'] .= ':00';

        $shift = new Shift([...$validated, 'is_rest_day' => $validated['is_rest_day'] ?? $current?->is_rest_day ?? false]);

        if ($shift->is_rest_day || $shift->status === 'cancelled') {
            return $validated;
        }

        $violations = app(ScheduleComplianceService::class)->violations(
            Employee::findOrFail($validated['employee_id']),
            $shift->shift_date,
            array_filter([$current?->id]),
            $shift
        );

        if ($violations) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'event_type' => 'policy_blocked',
                'user_role' => $request->user()->role,
                'intent' => 'shift_crud',
                'rbac_scope_checked' => 'hr_admin',
                'status' => 'blocked',
                'details' => 'Hard policy gate, nothing changed: '.implode(' ', $violations),
            ]);

            throw ValidationException::withMessages(['shift_date' => $violations]);
        }

        return $validated;
    }

    /**
     * Show what copying the previous week would add. Nothing is saved until HR Admin confirms.
     */
    public function draft(Request $request, AloraAgentService $agent): View
    {
        [$department, $from] = $this->draftTarget($request);

        return view('shifts.draft', [
            'department' => $department,
            'from' => $from,
            'headers' => AloraAgentService::ROSTER_HEADERS,
            ...$agent->previewWeekCopy($request->user(), $department, $from),
        ]);
    }

    public function storeDraft(Request $request, AloraAgentService $agent): RedirectResponse
    {
        [$department, $from] = $this->draftTarget($request);

        return $this->afterAgentAction(
            $agent->copyPreviousWeek($request->user(), $department, $from),
            redirect()->route('shifts.index', ['week' => $from->toDateString(), 'department_id' => $department->id])
        );
    }

    /**
     * @return array{Department, Carbon} the team and the Monday of a week that has not started
     */
    private function draftTarget(Request $request): array
    {
        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'week' => ['nullable', 'date'],
        ]);
        $nextMonday = today()->next(Carbon::MONDAY);
        $chosen = Carbon::parse($validated['week'] ?? $nextMonday)->startOfWeek(Carbon::MONDAY);

        return [Department::findOrFail($validated['department_id']), $chosen->max($nextMonday)];
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedShift($request);
        $employee = Employee::findOrFail($validated['employee_id']);

        $shift = Shift::create([
            ...$validated,
            'department_id' => $employee->department_id,
            'created_by_user_id' => $request->user()->id,
            'auto_generated' => false,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_shift_created',
            'user_role' => $request->user()->role,
            'intent' => 'shift_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Scheduled manual {$shift->shift_type} shift for {$employee->full_name} on {$shift->shift_date->toDateString()}.",
        ]);

        return redirect()->route('shifts.index')
            ->with('status', "Shift scheduled for {$employee->full_name} on {$shift->shift_date->format('d M Y')}.");
    }

    public function edit(Shift $shift): View
    {
        return view('shifts.form', [
            'shift' => $shift,
            'employees' => Employee::with('department')->orderBy('full_name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $this->validatedShift($request, $shift);
        $employee = Employee::findOrFail($validated['employee_id']);

        $shift->update([
            ...$validated,
            'department_id' => $employee->department_id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_shift_updated',
            'user_role' => $request->user()->role,
            'intent' => 'shift_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Updated shift #{$shift->id} for {$employee->full_name} ({$shift->shift_date->toDateString()}).",
        ]);

        return redirect()->route('shifts.index')
            ->with('status', "Shift #{$shift->id} updated successfully.");
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse
    {
        $info = "#{$shift->id} ({$shift->employee->full_name} · {$shift->shift_date->toDateString()})";
        $shift->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_shift_deleted',
            'user_role' => $request->user()->role,
            'intent' => 'shift_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Deleted shift {$info}.",
        ]);

        return redirect()->route('shifts.index')
            ->with('status', "Shift {$info} deleted.");
    }
}
