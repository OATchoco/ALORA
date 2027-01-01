<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\StaffRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Employee::with('department')->visibleTo($request->user())->orderBy('employee_code');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->input('status') === 'removed' && $request->user()->isHrAdmin()) {
            $query->onlyTrashed();
        } elseif ($request->filled('status')) {
            $query->where('employment_status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('full_name', 'like', $term)
                    ->orWhere('employee_code', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('position', 'like', $term);
            });
        }

        return view('employees.index', [
            'employees' => $query->paginate(10)->withQueryString(),
            'departments' => Department::visibleTo($request->user())->orderBy('name')->get(),
            'filters' => $request->only(['department_id', 'status', 'search']),
        ]);
    }

    public function show(Request $request, Employee $employee): View
    {
        abort_unless($employee->isVisibleTo($request->user()), 403, 'This employee is not in your team.');

        $relations = [
            'department',
            'shifts' => fn ($q) => $q->orderByDesc('shift_date')->take(10),
            'attendanceLogs' => fn ($q) => $q->orderByDesc('attendance_date')->take(10),
        ];

        if ($request->user()->isHrAdmin()) {
            $relations['payrollDrafts'] = fn ($q) => $q->latest()->take(6);
        }

        $employee->load($relations);

        return view('employees.show', [
            'employee' => $employee,
            'lateCount' => $employee->attendanceLogs()->where('status', 'late')->count(),
        ]);
    }

    public function create(): View
    {
        return view('employees.form', [
            'employee' => new Employee([
                'employment_status' => 'active',
                'allowance_rm' => 300.00,
                'annual_leave_balance' => 14,
                'medical_leave_balance' => 14,
                'hired_at' => now()->toDateString(),
            ]),
            'departments' => Department::orderBy('name')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:20', 'unique:employees,employee_code'],
            'email' => ['required', 'email', 'max:120', 'unique:employees,email'],
            ...$this->profileRules(),
        ]);

        $employee = Employee::create($validated);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_employee_created',
            'user_role' => $request->user()->role,
            'intent' => 'employee_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Created employee {$employee->employee_code} ({$employee->full_name}).",
        ]);

        return redirect()->route('employees.index')
            ->with('status', "Employee {$employee->employee_code} ({$employee->full_name}) added successfully.");
    }

    public function edit(Employee $employee): View
    {
        return view('employees.form', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:20', Rule::unique('employees', 'employee_code')->ignore($employee->id)],
            'email' => ['required', 'email', 'max:120', Rule::unique('employees', 'email')->ignore($employee->id)],
            ...$this->profileRules(),
        ]);

        $employee->update($validated);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_employee_updated',
            'user_role' => $request->user()->role,
            'intent' => 'employee_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "HR Admin updated {$employee->employee_code} ({$employee->full_name}).",
        ]);

        return redirect()->route('employees.index')
            ->with('status', "Employee {$employee->employee_code} updated successfully.");
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function profileRules(): array
    {
        return [
            'department_id' => ['required', 'exists:departments,id'],
            'full_name' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:100'],
            'employment_status' => ['required', Rule::in(['active', 'probation', 'inactive'])],
            'base_salary_rm' => ['required', 'numeric', 'min:1500', 'max:100000'],
            'allowance_rm' => ['required', 'numeric', 'min:0', 'max:50000'],
            'ot_exception_reason' => ['nullable', 'string', 'max:160'],
            'is_shift_worker' => ['sometimes', 'boolean'],
            'annual_leave_balance' => ['required', 'integer', 'min:0', 'max:60'],
            'medical_leave_balance' => ['required', 'integer', 'min:0', 'max:60'],
            'hired_at' => ['required', 'date'],
        ];
    }

    /**
     * Soft delete: payroll, attendance and request history stay. Work still planned for the employee is closed.
     */
    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        $label = "{$employee->employee_code} ({$employee->full_name})";

        DB::transaction(function () use ($employee): void {
            $employee->shifts()->whereDate('shift_date', '>', today()->toDateString())->delete();
            $employee->staffRequests()->whereIn('status', StaffRequest::OPEN_STATUSES)->update(['status' => StaffRequest::CANCELLED]);
            $employee->delete();
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_employee_deleted',
            'user_role' => $request->user()->role,
            'intent' => 'employee_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Deleted employee {$label}.",
        ]);

        return redirect()->route('employees.index')
            ->with('status', "Employee {$label} removed from directory. The records are kept and can be restored.");
    }

    public function restore(Request $request, Employee $employee): RedirectResponse
    {
        $employee->restore();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_employee_restored',
            'user_role' => $request->user()->role,
            'intent' => 'employee_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Restored employee {$employee->employee_code} ({$employee->full_name}).",
        ]);

        return redirect()->route('employees.show', $employee)->with('status', "{$employee->full_name} is back in the directory.");
    }
}
