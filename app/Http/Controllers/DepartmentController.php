<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        return view('departments.index', [
            'departments' => Department::with('manager')
                ->visibleTo($request->user())
                ->withCount(['employees', 'shifts', 'policyDocuments'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function show(Request $request, Department $department): View
    {
        abort_unless($request->user()->isHrAdmin() || $department->manager_user_id === $request->user()->id, 403, 'This is not your team.');

        $allowedScopes = $request->user()->allowedPolicyScopes();

        $department->load([
            'manager',
            'employees' => fn ($q) => $q->orderBy('employee_code'),
            'policyDocuments' => fn ($q) => $q->whereIn('access_scope', $allowedScopes)->orderBy('code'),
        ])->loadCount(['employees', 'shifts', 'policyDocuments']);

        return view('departments.show', [
            'department' => $department,
        ]);
    }

    public function create(): View
    {
        return view('departments.form', [
            'department' => new Department,
            'managers' => User::whereIn('role', [User::ROLE_MANAGER, User::ROLE_HR_ADMIN])->orderBy('name')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:80', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'manager_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $dept = Department::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_department_created',
            'user_role' => $request->user()->role,
            'intent' => 'department_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Created department {$dept->code} ({$dept->name}).",
        ]);

        return redirect()->route('departments.index')
            ->with('status', "Department {$dept->name} created.");
    }

    public function edit(Department $department): View
    {
        return view('departments.form', [
            'department' => $department,
            'managers' => User::whereIn('role', [User::ROLE_MANAGER, User::ROLE_HR_ADMIN])->orderBy('name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:80', Rule::unique('departments', 'name')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'manager_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $department->update([
            ...$validated,
            'code' => strtoupper($validated['code']),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_department_updated',
            'user_role' => $request->user()->role,
            'intent' => 'department_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Updated department {$department->code} ({$department->name}).",
        ]);

        return redirect()->route('departments.index')
            ->with('status', "Department {$department->name} updated.");
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        if ($department->employees()->exists()) {
            return back()->with('error', "Cannot delete {$department->name} while {$department->employees()->count()} employee(s) are still assigned to it.");
        }

        $name = $department->name;
        $department->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_department_deleted',
            'user_role' => $request->user()->role,
            'intent' => 'department_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Deleted department {$name}.",
        ]);

        return redirect()->route('departments.index')
            ->with('status', "Department {$name} deleted.");
    }
}
