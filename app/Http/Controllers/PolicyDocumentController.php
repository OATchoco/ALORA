<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\PolicyDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PolicyDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $allowedScopes = $request->user()->allowedPolicyScopes();

        // Enforce Pre-Retrieval RBAC on Policy list as well!
        $query = PolicyDocument::with('department')
            ->whereIn('access_scope', $allowedScopes)
            ->orderByRaw("CASE WHEN code LIKE 'FAQ-%' THEN 1 ELSE 0 END")
            ->orderBy('code');

        if ($request->filled('access_scope') && in_array($request->string('access_scope')->toString(), $allowedScopes, true)) {
            $query->where('access_scope', $request->string('access_scope')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('code', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('keywords', 'like', $term)
                    ->orWhere('content', 'like', $term);
            });
        }

        return view('policies.index', [
            'policies' => $query->paginate(10)->withQueryString(),
            'allowedScopes' => $allowedScopes,
            'filters' => $request->only(['access_scope', 'category', 'search']),
        ]);
    }

    public function show(Request $request, PolicyDocument $policy): View
    {
        if (! in_array($policy->access_scope, $request->user()->allowedPolicyScopes(), true)) {
            abort(403, "Pre-Retrieval RBAC denied access to policy {$policy->code} (requires {$policy->access_scope} scope).");
        }

        $policy->load(['department', 'updatedBy']);

        return view('policies.show', [
            'policy' => $policy,
        ]);
    }

    public function create(): View
    {
        return view('policies.form', [
            'policy' => new PolicyDocument([
                'access_scope' => 'public',
                'category' => 'leave',
            ]),
            'departments' => Department::orderBy('name')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:policy_documents,code'],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(['leave', 'attendance', 'compensation', 'conduct', 'payroll'])],
            'access_scope' => ['required', Rule::in(['public', 'manager', 'hr_admin'])],
            'keywords' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'min:15'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $policy = PolicyDocument::create([
            ...$validated,
            'updated_by_user_id' => $request->user()->id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_policy_created',
            'user_role' => $request->user()->role,
            'intent' => 'policy_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Created RAG policy {$policy->code} ({$policy->title}, scope: {$policy->access_scope}).",
        ]);

        return redirect()->route('policies.index')
            ->with('status', "Policy {$policy->code} added to RBAC-RAG knowledge base.");
    }

    public function edit(PolicyDocument $policy): View
    {
        return view('policies.form', [
            'policy' => $policy,
            'departments' => Department::orderBy('name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, PolicyDocument $policy): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('policy_documents', 'code')->ignore($policy->id)],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(['leave', 'attendance', 'compensation', 'conduct', 'payroll'])],
            'access_scope' => ['required', Rule::in(['public', 'manager', 'hr_admin'])],
            'keywords' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'min:15'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $policy->update([
            ...$validated,
            'updated_by_user_id' => $request->user()->id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_policy_updated',
            'user_role' => $request->user()->role,
            'intent' => 'policy_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Updated RAG policy {$policy->code} (scope: {$policy->access_scope}).",
        ]);

        return redirect()->route('policies.index')
            ->with('status', "Policy {$policy->code} updated successfully.");
    }

    public function destroy(Request $request, PolicyDocument $policy): RedirectResponse
    {
        $code = $policy->code;
        $policy->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_policy_deleted',
            'user_role' => $request->user()->role,
            'intent' => 'policy_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Deleted RAG policy {$code}.",
        ]);

        return redirect()->route('policies.index')
            ->with('status', "Policy {$code} deleted.");
    }
}
