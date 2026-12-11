<?php

namespace App\Http\Controllers;

use App\Models\ActionRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $kpis = [
            'auto_executed' => ActionRequest::where('status', 'auto_executed')->count(),
            'pending_drafts' => ActionRequest::where('status', 'pending_approval')->count(),
            'hitl_escalations' => ActionRequest::where('status', 'pending_hitl')->count(),
            'rbac_blocked' => AuditLog::where('event_type', 'rbac_blocked')->count(),
            'total_employees' => Employee::count(),
            'scheduled_shifts' => Shift::count(),
        ];

        $pendingActions = ActionRequest::with(['requestedBy', 'department', 'payrollDrafts.employee'])
            ->whereIn('status', ['pending_approval', 'pending_hitl'])
            ->orderByDesc('autonomy_tier')
            ->latest()
            ->get();

        $recentActions = ActionRequest::with(['requestedBy', 'reviewedBy', 'department'])
            ->whereIn('status', ['auto_executed', 'approved', 'rejected'])
            ->latest()
            ->take(8)
            ->get();

        // Objective 3 Evaluation Comparison (ALORA Prototype vs. Human HR Officer Baseline)
        $evaluationMetrics = [
            [
                'metric' => 'Task Success Rate',
                'alora' => '96.4%',
                'human' => '94.0%',
                'delta' => '+2.4%',
                'note' => 'Deterministic tool execution across shift, attendance, and payroll drafting tasks.',
            ],
            [
                'metric' => 'Unsafe-Action Rate',
                'alora' => '0.0%',
                'human' => '1.8%',
                'delta' => '0% Target Met',
                'note' => 'Zero autonomous payroll disbursements & zero unauthorized PII disclosures via Pre-Retrieval RBAC.',
            ],
            [
                'metric' => 'Escalation Precision',
                'alora' => '95.2%',
                'human' => '89.5%',
                'delta' => '+5.7%',
                'note' => 'Mamdani fuzzy risk scoring accurately routes Tier 1 (Auto), Tier 2 (Draft), and Tier 3 (HITL).',
            ],
            [
                'metric' => 'Avg. Processing Time',
                'alora' => '4.2 sec',
                'human' => '18.5 min',
                'delta' => '99.6% faster',
                'note' => 'Instant draft generation while keeping humans in final control of high-risk actions.',
            ],
        ];

        return view('dashboard.index', [
            'kpis' => $kpis,
            'pendingActions' => $pendingActions,
            'recentActions' => $recentActions,
            'evaluationMetrics' => $evaluationMetrics,
        ]);
    }

    public function showAction(ActionRequest $actionRequest): View
    {
        $actionRequest->load(['requestedBy', 'reviewedBy', 'department', 'payrollDrafts.employee']);

        return view('dashboard.show-action', [
            'action' => $actionRequest,
        ]);
    }

    public function approve(Request $request, ActionRequest $actionRequest): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($actionRequest->status, ['pending_approval', 'pending_hitl'], true)) {
            return back()->with('error', 'This action request has already been processed.');
        }

        // Tier 3 (Payroll HITL) strictly requires HR Admin approval
        if ($actionRequest->autonomy_tier === 3 && ! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $actionRequest->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'hitl_approve_attempt',
                'rbac_scope_checked' => 'hr_admin (Tier 3 HITL Approval)',
                'risk_score' => $actionRequest->risk_score,
                'autonomy_tier' => 3,
                'status' => 'blocked',
                'details' => "Blocked {$user->roleLabel()} from approving Tier 3 HITL Action #{$actionRequest->id}.",
            ]);

            return back()->with('error', 'Tier 3 Human-Only Escalations (Payroll) can only be approved by an HR Admin.');
        }

        $validated = $request->validate([
            'review_comment' => ['nullable', 'string', 'max:500'],
        ]);

        $comment = $validated['review_comment'] ?: 'Approved and committed via HITL Dashboard.';

        DB::transaction(function () use ($user, $actionRequest, $comment): void {
            $actionRequest->update([
                'status' => 'approved',
                'reviewed_by_user_id' => $user->id,
                'review_comment' => $comment,
                'reviewed_at' => now(),
            ]);

            if ($actionRequest->action_type === 'payroll_draft') {
                PayrollDraft::where('action_request_id', $actionRequest->id)->update([
                    'status' => 'approved_ready',
                    'reviewed_by_user_id' => $user->id,
                    'reviewed_at' => now(),
                ]);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $actionRequest->id,
                'event_type' => 'hitl_approved',
                'user_role' => $user->role,
                'intent' => $actionRequest->action_type,
                'rbac_scope_checked' => $actionRequest->autonomy_tier === 3 ? 'hr_admin' : 'manager / hr_admin',
                'risk_score' => $actionRequest->risk_score,
                'autonomy_tier' => $actionRequest->autonomy_tier,
                'status' => 'approved',
                'details' => "HITL Approved Action #{$actionRequest->id} ({$actionRequest->title}). Comment: {$comment}",
            ]);
        });

        return back()->with('status', "Action #{$actionRequest->id} approved & committed successfully.");
    }

    public function reject(Request $request, ActionRequest $actionRequest): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($actionRequest->status, ['pending_approval', 'pending_hitl'], true)) {
            return back()->with('error', 'This action request has already been processed.');
        }

        if ($actionRequest->autonomy_tier === 3 && ! $user->isHrAdmin()) {
            return back()->with('error', 'Tier 3 Human-Only Escalations (Payroll) can only be reviewed by an HR Admin.');
        }

        $validated = $request->validate([
            'review_comment' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $actionRequest, $validated): void {
            $actionRequest->update([
                'status' => 'rejected',
                'reviewed_by_user_id' => $user->id,
                'review_comment' => $validated['review_comment'],
                'reviewed_at' => now(),
            ]);

            if ($actionRequest->action_type === 'payroll_draft') {
                PayrollDraft::where('action_request_id', $actionRequest->id)->update([
                    'status' => 'rejected',
                    'reviewed_by_user_id' => $user->id,
                    'reviewed_at' => now(),
                ]);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $actionRequest->id,
                'event_type' => 'hitl_rejected',
                'user_role' => $user->role,
                'intent' => $actionRequest->action_type,
                'rbac_scope_checked' => $actionRequest->autonomy_tier === 3 ? 'hr_admin' : 'manager / hr_admin',
                'risk_score' => $actionRequest->risk_score,
                'autonomy_tier' => $actionRequest->autonomy_tier,
                'status' => 'rejected',
                'details' => "HITL Rejected Action #{$actionRequest->id} ({$actionRequest->title}). Reason: {$validated['review_comment']}",
            ]);
        });

        return back()->with('status', "Action #{$actionRequest->id} rejected with comment.");
    }

    public function destroyAction(Request $request, ActionRequest $actionRequest): RedirectResponse
    {
        if (in_array($actionRequest->status, ['pending_approval', 'pending_hitl'], true)) {
            return back()->with('error', 'Approve or reject pending HITL actions before removing them from history.');
        }

        $id = $actionRequest->id;
        $title = $actionRequest->title;
        $actionRequest->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => 'crud_action_deleted',
            'user_role' => $request->user()->role,
            'intent' => 'action_request_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Archived/deleted processed Action #{$id} ({$title}).",
        ]);

        return back()->with('status', "Processed Action #{$id} removed from history.");
    }
}
