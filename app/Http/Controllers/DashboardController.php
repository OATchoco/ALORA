<?php

namespace App\Http\Controllers;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\PolicyDocument;
use App\Models\Shift;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\ActionAlertService;
use App\Services\ActionRollbackService;
use App\Services\AloraAgentService;
use App\Services\DailyAttendanceSimulationService;
use App\Services\PayrollService;
use App\Services\WorkflowMailService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DailyAttendanceSimulationService $attendanceSim): View
    {
        $attendanceSim->syncIfDue();

        $user = $request->user();

        if ($user->isStaff()) {
            return $this->staffDashboard($user);
        }

        $staffRequestsToReview = StaffRequest::with(['employee.department', 'swapWithEmployee'])
            ->reviewableBy($user)
            ->oldest()
            ->get();

        return view('dashboard.index', [
            'staffRequestsToReview' => $staffRequestsToReview,
            'personal' => $this->buildPersonalOverview($user),
            ...($user->isHrAdmin() ? $this->governance() : []),
        ]);
    }

    /**
     * Approval queue, history and counters. HR Admin only.
     *
     * @return array<string, mixed>
     */
    private function governance(): array
    {
        return [
            'kpis' => [
                'auto_executed' => ActionRequest::where('status', 'auto_executed')->count(),
                'pending_drafts' => ActionRequest::where('status', 'pending_approval')->count(),
                'hitl_escalations' => ActionRequest::where('status', 'pending_hitl')->count(),
                'blocked' => AuditLog::where('status', 'blocked')->count(),
                'scheduled_shifts' => Shift::count(),
            ],
            'pendingActions' => ActionRequest::with(['requestedBy', 'department', 'payrollDrafts.employee'])
                ->whereIn('status', ActionRequest::PENDING_STATUSES)
                ->orderByDesc('autonomy_tier')
                ->latest()
                ->get(),
            'recentActions' => ActionRequest::with(['requestedBy', 'reviewedBy', 'department'])
                ->whereIn('status', ['auto_executed', 'approved', 'rejected', ActionRequest::ROLLED_BACK])
                ->latest()
                ->take(8)
                ->get(),
        ];
    }

    /**
     * Personal Employee Self-Service Dashboard for Staff users.
     * Shows ONLY the logged-in employee's own leave, shifts, attendance, public policies,
     * and dynamic Month-to-Date (MTD) accrued salary based on working days completed up to today.
     */
    private function staffDashboard(User $user): View
    {
        $personal = $this->buildPersonalOverview($user);
        $publicPolicies = PolicyDocument::where('access_scope', 'public')
            ->where('code', 'not like', 'FAQ-%')
            ->orderBy('code')
            ->get();

        $myRequests = StaffRequest::with('swapWithEmployee')
            ->where('employee_id', $user->employee?->id)
            ->latest('id')
            ->take(5)
            ->get();

        return view('dashboard.staff', array_merge($personal, [
            'publicPolicies' => $publicPolicies,
            'myRequests' => $myRequests,
        ]));
    }

    /**
     * Build personal MTD earned salary, leave balances, shifts, and attendance for any role.
     *
     * @return array<string, mixed>
     */
    private function buildPersonalOverview(User $user): array
    {
        $employee = $user->employee()->with('department')->first();

        $myShifts = $employee
            ? Shift::where('employee_id', $employee->id)
                ->where('status', '!=', 'cancelled')
                ->whereDate('shift_date', '>=', now()->startOfWeek()->toDateString())
                ->orderBy('shift_date')
                ->take(8)
                ->get()
            : collect();

        $myAttendance = $employee
            ? AttendanceLog::where('employee_id', $employee->id)
                ->orderByDesc('attendance_date')
                ->take(8)
                ->get()
            : collect();

        // Calculate dynamic Month-to-Date (MTD) earned salary based on working days completed up to today
        $monthStart = Carbon::now()->startOfMonth();
        $today = Carbon::now()->startOfDay();
        $monthEnd = Carbon::now()->endOfMonth();

        $totalWorkdaysMonth = $this->countWeekdays($monthStart, $monthEnd);
        $elapsedWorkdays = $this->countWeekdays($monthStart, $today);

        $loggedWorkedDays = 0;
        $absentDays = 0;
        $lateCount = 0;
        $onTimeCount = 0;

        if ($employee) {
            $monthLogs = AttendanceLog::where('employee_id', $employee->id)
                ->whereBetween('attendance_date', [$monthStart->toDateString(), $today->toDateString()])
                ->get();

            $loggedWorkedDays = $monthLogs->whereIn('status', ['present', 'late'])->count();
            $absentDays = $monthLogs->where('status', 'absent')->count();
            $lateCount = AttendanceLog::where('employee_id', $employee->id)->where('status', 'late')->count();
            $onTimeCount = AttendanceLog::where('employee_id', $employee->id)->where('status', 'present')->count();
        }

        $effectiveWorkedDays = min(
            $totalWorkdaysMonth,
            max(0, max($elapsedWorkdays, $loggedWorkedDays) - $absentDays)
        );

        $baseSalary = $employee ? (float) $employee->base_salary_rm : 0.0;
        $allowance = $employee ? (float) $employee->allowance_rm : 0.0;
        $monthlyGross = $baseSalary + $allowance;

        $dailyBaseRate = $totalWorkdaysMonth > 0 ? round($baseSalary / $totalWorkdaysMonth, 2) : 0.0;
        $dailyGrossRate = $totalWorkdaysMonth > 0 ? round($monthlyGross / $totalWorkdaysMonth, 2) : 0.0;

        $earnedBase = round($dailyBaseRate * $effectiveWorkedDays, 2);
        $earnedAllowance = $totalWorkdaysMonth > 0 ? round(($allowance / $totalWorkdaysMonth) * $effectiveWorkedDays, 2) : 0.0;
        $earnedGross = round($earnedBase + $earnedAllowance, 2);
        $contributions = $employee ? app(PayrollService::class)->monthlyContributions($employee, $monthStart) : null;
        $earnedShare = $totalWorkdaysMonth > 0 ? $effectiveWorkedDays / $totalWorkdaysMonth : 0;
        $estimatedEpf = round(($contributions['epf'] ?? 0) * $earnedShare, 2);
        $estimatedSocso = round((($contributions['socso'] ?? 0) + ($contributions['eis'] ?? 0)) * $earnedShare, 2);
        $earnedNet = round(max(0, $earnedGross - $estimatedEpf - $estimatedSocso), 2);
        $progressPct = $totalWorkdaysMonth > 0 ? round(($effectiveWorkedDays / $totalWorkdaysMonth) * 100, 1) : 0.0;

        $earnings = [
            'period_label' => $today->format('F Y'),
            'as_of_date' => $today->format('D, d M Y'),
            'worked_days' => $effectiveWorkedDays,
            'total_workdays' => $totalWorkdaysMonth,
            'absent_days' => $absentDays,
            'daily_gross_rate' => $dailyGrossRate,
            'monthly_gross' => $monthlyGross,
            'earned_base' => $earnedBase,
            'earned_allowance' => $earnedAllowance,
            'earned_gross' => $earnedGross,
            'estimated_epf' => $estimatedEpf,
            'estimated_socso' => $estimatedSocso,
            'earned_net' => $earnedNet,
            'progress_pct' => $progressPct,
        ];

        return [
            'employee' => $employee,
            'earnings' => $earnings,
            'myShifts' => $myShifts,
            'myAttendance' => $myAttendance,
            'onTimeCount' => $onTimeCount,
            'lateCount' => $lateCount,
            'payslips' => $employee?->payrollDrafts()->where('status', PayrollDraft::APPROVED)->orderByDesc('pay_period')->take(6)->get() ?? collect(),
        ];
    }

    private function countWeekdays(Carbon $start, Carbon $end): int
    {
        if ($end->lt($start)) {
            return 0;
        }

        $count = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            if (! $cursor->isWeekend()) {
                $count++;
            }
            $cursor->addDay();
        }

        return $count;
    }

    public function showAction(ActionRequest $actionRequest): View
    {
        $actionRequest->load(['requestedBy', 'reviewedBy', 'department', 'payrollDrafts.employee']);

        return view('dashboard.show-action', [
            'action' => $actionRequest,
        ]);
    }

    public function approve(Request $request, ActionRequest $actionRequest, WorkflowMailService $mailer, PayrollService $payroll, AloraAgentService $agent, ActionAlertService $alerts): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($actionRequest->status, ActionRequest::PENDING_STATUSES, true)) {
            return back()->with('error', 'This action request has already been processed.');
        }

        $validated = $request->validate([
            'review_comment' => ['nullable', 'string', 'max:500'],
        ]);

        if ($actionRequest->isRosterDraft()) {
            try {
                $agent->executeDraft($actionRequest, $user);
            } catch (\DomainException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $comment = $validated['review_comment'] ?: 'Approved and committed via HITL Dashboard.';

        DB::transaction(function () use ($user, $actionRequest, $comment, $payroll): void {
            $actionRequest->update([
                'status' => 'approved',
                'reviewed_by_user_id' => $user->id,
                'review_comment' => $comment,
                'reviewed_at' => now(),
            ]);

            if ($actionRequest->action_type === 'payroll_draft') {
                $payroll->approve($actionRequest, $user);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $actionRequest->id,
                'event_type' => 'hitl_approved',
                'user_role' => $user->role,
                'intent' => $actionRequest->action_type,
                'rbac_scope_checked' => 'hr_admin',
                'risk_score' => $actionRequest->risk_score,
                'autonomy_tier' => $actionRequest->autonomy_tier,
                'status' => 'approved',
                'details' => "HITL Approved Action #{$actionRequest->id} ({$actionRequest->title}). Comment: {$comment}",
            ]);
        });

        $alerts->decided($actionRequest);
        $mailNote = '';
        if ($actionRequest->action_type === 'attendance_anomaly_report') {
            $emailLog = $mailer->dispatchCoachingApprovedEmail($actionRequest->fresh(), $user);
            $mailNote = $emailLog->delivery_status === 'sent'
                ? " Coaching advisory email sent to {$emailLog->recipient_email}."
                : " Coaching advisory email logged in Email Outbox ({$emailLog->recipient_email}).";
        }

        if ($actionRequest->action_type === 'payroll_draft') {
            return redirect()->route('actions.show', $actionRequest)->with('status', "Action #{$actionRequest->id} approved. The payroll file is ready to download.");
        }

        return back()->with('status', "Action #{$actionRequest->id} approved & committed successfully.{$mailNote}");
    }

    public function reject(Request $request, ActionRequest $actionRequest, PayrollService $payroll, ActionAlertService $alerts): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($actionRequest->status, ActionRequest::PENDING_STATUSES, true)) {
            return back()->with('error', 'This action request has already been processed.');
        }

        $validated = $request->validate([
            'review_comment' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $actionRequest, $validated, $payroll): void {
            $actionRequest->update([
                'status' => 'rejected',
                'reviewed_by_user_id' => $user->id,
                'review_comment' => $validated['review_comment'],
                'reviewed_at' => now(),
            ]);

            if ($actionRequest->action_type === 'payroll_draft') {
                $payroll->reject($actionRequest, $user);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $actionRequest->id,
                'event_type' => 'hitl_rejected',
                'user_role' => $user->role,
                'intent' => $actionRequest->action_type,
                'rbac_scope_checked' => 'hr_admin',
                'risk_score' => $actionRequest->risk_score,
                'autonomy_tier' => $actionRequest->autonomy_tier,
                'status' => 'rejected',
                'details' => "HITL Rejected Action #{$actionRequest->id} ({$actionRequest->title}). Reason: {$validated['review_comment']}",
            ]);
        });

        $alerts->decided($actionRequest);

        return back()->with('status', "Action #{$actionRequest->id} rejected with comment.");
    }

    public function rollback(Request $request, ActionRequest $actionRequest, ActionRollbackService $rollback): RedirectResponse
    {
        try {
            $rollback->rollBack($actionRequest, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Action #{$actionRequest->id} rolled back. The records are as they were before it.");
    }

    public function destroyAction(Request $request, ActionRequest $actionRequest): RedirectResponse
    {
        if (in_array($actionRequest->status, ActionRequest::PENDING_STATUSES, true)) {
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
