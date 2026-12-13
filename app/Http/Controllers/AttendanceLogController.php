<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Services\DailyAttendanceSimulationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceLogController extends Controller
{
    public function index(Request $request, DailyAttendanceSimulationService $attendanceSim): View
    {
        $attendanceSim->syncIfDue();

        $query = AttendanceLog::with('employee.department')
            ->orderByDesc('attendance_date')
            ->latest('id');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('attendance.index', [
            'logs' => $query->paginate(12)->withQueryString(),
            'employees' => Employee::orderBy('full_name')->get(),
            'filters' => $request->only(['employee_id', 'status']),
            'liveSummary' => $attendanceSim->getTodayLiveSummary(),
        ]);
    }

    public function sync(Request $request, DailyAttendanceSimulationService $attendanceSim): RedirectResponse
    {
        $result = $attendanceSim->syncUpToNow();

        return redirect()->route('attendance.index')->with(
            'status',
            "Live shift attendance synced (MYT): {$result['clocked_in']} new clock-in(s), {$result['clocked_out']} clock-out(s) recorded."
        );
    }

    public function show(AttendanceLog $attendance): View
    {
        $attendance->load('employee.department');

        $employeeLateCount = AttendanceLog::where('employee_id', $attendance->employee_id)
            ->where('status', 'late')
            ->count();

        return view('attendance.show', [
            'attendance' => $attendance,
            'employeeLateCount' => $employeeLateCount,
        ]);
    }

    public function create(): View
    {
        return view('attendance.form', [
            'attendance' => new AttendanceLog([
                'attendance_date' => now()->toDateString(),
                'scheduled_in' => '08:00',
                'actual_in' => '08:00',
                'actual_out' => '17:00',
                'late_minutes' => 0,
                'status' => 'present',
            ]),
            'employees' => Employee::with('department')->orderBy('full_name')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isHrAdmin = $request->user()->isHrAdmin();

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'scheduled_in' => ['required', 'date_format:H:i'],
            'actual_in' => ['nullable', 'date_format:H:i'],
            'actual_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', Rule::in(['present', 'late', 'absent', 'on_leave'])],
            'remarks' => $isHrAdmin
                ? ['nullable', 'string', 'max:255']
                : ['required', 'string', 'min:5', 'max:255'],
        ], [
            'remarks.required' => 'Please provide a reason for logging a manual attendance entry (e.g. Staff forgot to clock in).',
        ]);

        // Integrity Guard: Managers can only add MISSING attendance logs (cannot duplicate/alter existing clock-ins)
        if (! $isHrAdmin) {
            $alreadyExists = AttendanceLog::where('employee_id', $validated['employee_id'])
                ->whereDate('attendance_date', $validated['attendance_date'])
                ->exists();

            if ($alreadyExists) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'attendance_date' => 'A clock-in record already exists for this employee on that date. For time-record integrity, only HR Admin can edit existing clock-in records.',
                    ]);
            }
        }

        $lateMinutes = $this->computeLateMinutes($validated['scheduled_in'], $validated['actual_in'] ?? null, $validated['status']);
        $status = $lateMinutes > 0 && $validated['status'] === 'present' ? 'late' : $validated['status'];

        $log = AttendanceLog::create([
            'employee_id' => $validated['employee_id'],
            'attendance_date' => $validated['attendance_date'],
            'scheduled_in' => $validated['scheduled_in'].':00',
            'actual_in' => ! empty($validated['actual_in']) ? $validated['actual_in'].':00' : null,
            'actual_out' => ! empty($validated['actual_out']) ? $validated['actual_out'].':00' : null,
            'late_minutes' => $lateMinutes,
            'status' => $status,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => $isHrAdmin ? 'crud_attendance_created' : 'manual_clock_in_override',
            'user_role' => $request->user()->role,
            'intent' => 'attendance_crud',
            'rbac_scope_checked' => $isHrAdmin ? 'hr_admin' : 'manager (Missing Clock-In)',
            'status' => 'executed',
            'details' => ($isHrAdmin ? 'Logged attendance' : 'Logged missing clock-in exception')." for {$log->employee->full_name} on {$log->attendance_date->toDateString()} ({$status}, {$lateMinutes}m late).",
        ]);

        return redirect()->route('attendance.index')
            ->with('status', "Attendance record added for {$log->employee->full_name}.");
    }

    public function edit(Request $request, AttendanceLog $attendance): View
    {
        abort_unless($request->user()->isHrAdmin(), 403, 'Only HR Admin can edit recorded attendance times.');

        return view('attendance.form', [
            'attendance' => $attendance,
            'employees' => Employee::with('department')->orderBy('full_name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, AttendanceLog $attendance): RedirectResponse
    {
        abort_unless($request->user()->isHrAdmin(), 403, 'Only HR Admin can edit recorded attendance times.');

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'scheduled_in' => ['required', 'date_format:H:i'],
            'actual_in' => ['nullable', 'date_format:H:i'],
            'actual_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', Rule::in(['present', 'late', 'absent', 'on_leave'])],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $lateMinutes = $this->computeLateMinutes($validated['scheduled_in'], $validated['actual_in'] ?? null, $validated['status']);
        $status = $lateMinutes > 0 && $validated['status'] === 'present' ? 'late' : $validated['status'];

        $attendance->update([
            'employee_id' => $validated['employee_id'],
            'attendance_date' => $validated['attendance_date'],
            'scheduled_in' => $validated['scheduled_in'].':00',
            'actual_in' => ! empty($validated['actual_in']) ? $validated['actual_in'].':00' : null,
            'actual_out' => ! empty($validated['actual_out']) ? $validated['actual_out'].':00' : null,
            'late_minutes' => $lateMinutes,
            'status' => $status,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_attendance_updated',
            'user_role' => $request->user()->role,
            'intent' => 'attendance_crud',
            'rbac_scope_checked' => 'hr_admin (Attendance Integrity)',
            'status' => 'executed',
            'details' => "HR Admin updated attendance #{$attendance->id} ({$status}, {$lateMinutes}m late).",
        ]);

        return redirect()->route('attendance.index')
            ->with('status', "Attendance record #{$attendance->id} updated.");
    }

    public function destroy(Request $request, AttendanceLog $attendance): RedirectResponse
    {
        abort_unless($request->user()->isHrAdmin(), 403, 'Only HR Admin can delete recorded attendance times.');

        $id = $attendance->id;
        $name = $attendance->employee->full_name;
        $attendance->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_attendance_deleted',
            'user_role' => $request->user()->role,
            'intent' => 'attendance_crud',
            'rbac_scope_checked' => 'hr_admin (Attendance Integrity)',
            'status' => 'executed',
            'details' => "HR Admin deleted attendance record #{$id} for {$name}.",
        ]);

        return redirect()->route('attendance.index')
            ->with('status', "Attendance record #{$id} deleted.");
    }

    private function computeLateMinutes(string $scheduledIn, ?string $actualIn, string $status): int
    {
        if (in_array($status, ['absent', 'on_leave'], true) || empty($actualIn)) {
            return 0;
        }

        $sched = Carbon::createFromFormat('H:i', $scheduledIn);
        $actual = Carbon::createFromFormat('H:i', $actualIn);

        return $actual->greaterThan($sched) ? (int) $sched->diffInMinutes($actual) : 0;
    }
}
