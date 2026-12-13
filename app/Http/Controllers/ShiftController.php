<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shift::with(['employee', 'department', 'createdBy'])
            ->orderByDesc('shift_date')
            ->orderBy('start_time');

        // Staff users only see their own personal shift roster
        if ($request->user()->isStaff()) {
            $employeeId = $request->user()->employee?->id;
            $query->where('employee_id', $employeeId ?? 0);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('shift_type')) {
            $query->where('shift_type', $request->string('shift_type')->toString());
        }

        if ($request->filled('shift_date')) {
            $query->whereDate('shift_date', $request->string('shift_date')->toString());
        }

        return view('shifts.index', [
            'shifts' => $query->paginate(12)->withQueryString(),
            'departments' => Department::orderBy('name')->get(),
            'filters' => $request->only(['department_id', 'shift_type', 'shift_date']),
        ]);
    }

    public function show(Request $request, Shift $shift): View
    {
        if ($request->user()->isStaff() && $shift->employee_id !== $request->user()->employee?->id) {
            abort(403, 'You can only view your own assigned shifts.');
        }

        $shift->load(['employee', 'department', 'createdBy']);

        return view('shifts.show', [
            'shift' => $shift,
        ]);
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'shift_date' => ['required', 'date'],
            'shift_type' => ['required', Rule::in(['morning', 'afternoon', 'night'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'status' => ['required', Rule::in(['scheduled', 'completed', 'cancelled'])],
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        $shift = Shift::create([
            ...$validated,
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'department_id' => $employee->department_id,
            'created_by_user_id' => $request->user()->id,
            'auto_generated' => false,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_shift_created',
            'user_role' => $request->user()->role,
            'intent' => 'shift_crud',
            'rbac_scope_checked' => 'manager / hr_admin',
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
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'shift_date' => ['required', 'date'],
            'shift_type' => ['required', Rule::in(['morning', 'afternoon', 'night'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'status' => ['required', Rule::in(['scheduled', 'completed', 'cancelled'])],
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        $shift->update([
            ...$validated,
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'department_id' => $employee->department_id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_shift_updated',
            'user_role' => $request->user()->role,
            'intent' => 'shift_crud',
            'rbac_scope_checked' => 'manager / hr_admin',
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
            'rbac_scope_checked' => 'manager / hr_admin',
            'status' => 'executed',
            'details' => "Deleted shift {$info}.",
        ]);

        return redirect()->route('shifts.index')
            ->with('status', "Shift {$info} deleted.");
    }
}
