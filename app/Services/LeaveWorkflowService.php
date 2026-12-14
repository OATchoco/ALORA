<?php

namespace App\Services;

use App\Mail\AloraWorkflowMail;
use App\Models\ActionRequest;
use App\Models\AppNotification;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class LeaveWorkflowService
{
    public function __construct(
        private readonly MamdaniFuzzyService $fuzzy,
        private readonly DailyAttendanceSimulationService $attendanceSim
    ) {}

    /**
     * Submit a staff leave application from Agent Chat:
     * 1. Runs live 3-factor AI assessment (Balance + Attendance Anomalies + Shift Coverage)
     * 2. Computes dynamic Mamdani Fuzzy Risk Score
     * 3. Saves LeaveRequest (pending_review)
     * 4. Generates & dispatches formal HR Email (to afiqazman48@gmail.com + email_logs)
     * 5. Pops live in-app Notification for HR Admin & Manager
     *
     * @return array{leave_request: LeaveRequest, email_log: EmailLog, assessment: array<string, mixed>, fuzzy: array<string, mixed>}
     */
    public function submitLeaveApplication(
        User $user,
        Employee $employee,
        Carbon $leaveDate,
        string $leaveType,
        string $reason,
        string $rawPrompt
    ): array {
        $this->attendanceSim->syncIfDue();

        $employee->loadMissing('department');
        $dateStr = $leaveDate->toDateString();
        $leaveLabel = $leaveType === 'medical' ? 'Medical Leave' : 'Annual Leave';
        $balanceCol = $leaveType === 'medical' ? 'medical_leave_balance' : 'annual_leave_balance';

        // Factor 1: Leave Balance
        $balanceBefore = (int) $employee->{$balanceCol};
        $sufficientBalance = $balanceBefore >= 1;

        // Factor 2: Attendance Anomaly Detection (cross-check real attendance_logs)
        $lateCount = AttendanceLog::where('employee_id', $employee->id)
            ->where('status', 'late')
            ->count();
        $totalLateMinutes = (int) AttendanceLog::where('employee_id', $employee->id)
            ->where('status', 'late')
            ->sum('late_minutes');
        $absentCount = AttendanceLog::where('employee_id', $employee->id)
            ->where('status', 'absent')
            ->count();

        if ($lateCount >= 3 || $absentCount >= 2) {
            $anomalyLevel = 'HIGH';
            $anomalySummary = "High Anomaly Flag: {$lateCount} late incident(s) ({$totalLateMinutes} mins total) — Formal Coaching protocol active; HR review strongly advised.";
        } elseif ($lateCount === 2 || $absentCount === 1) {
            $anomalyLevel = 'MODERATE';
            $anomalySummary = "Moderate Watch: {$lateCount} late incident(s) ({$totalLateMinutes} mins total) — Verbal reminder threshold reached.";
        } else {
            $anomalyLevel = 'CLEAN';
            $anomalySummary = "Clean Record: {$lateCount} late incident(s) ({$totalLateMinutes} mins) — Good attendance standing.";
        }

        // Factor 3: Department Shift Coverage on Requested Date
        $deptTotalStaff = Employee::where('department_id', $employee->department_id)->count();
        $alreadyOnLeaveCount = AttendanceLog::whereDate('attendance_date', $dateStr)
            ->where('status', 'on_leave')
            ->whereHas('employee', fn ($q) => $q->where('department_id', $employee->department_id))
            ->where('employee_id', '!=', $employee->id)
            ->count();

        $availableAfter = max(0, $deptTotalStaff - $alreadyOnLeaveCount - 1);
        $coveragePct = $deptTotalStaff > 0 ? round(($availableAfter / $deptTotalStaff) * 100, 1) : 100.0;
        $coverageSafe = $coveragePct >= 60.0;
        $coverageSummary = $coverageSafe
            ? "Safe Coverage ({$availableAfter}/{$deptTotalStaff} {$employee->department->name} staff available, {$coveragePct}% — auto-rebalance possible)."
            : "Understaffing Risk (only {$availableAfter}/{$deptTotalStaff} {$employee->department->name} staff remaining, {$coveragePct}%).";

        // Dynamic Mamdani Fuzzy Risk Evaluation based on the 3 live MySQL factors
        $impact = 32;
        if (! $sufficientBalance) {
            $impact += 30;
        }
        if ($anomalyLevel === 'HIGH') {
            $impact += 24;
        } elseif ($anomalyLevel === 'MODERATE') {
            $impact += 12;
        }
        if (! $coverageSafe) {
            $impact += 22;
        }
        $impact = min(98, $impact);

        $sensitivity = ($anomalyLevel === 'HIGH' || $leaveType === 'medical') ? 58 : 42;
        $reversibility = (! $coverageSafe || $anomalyLevel === 'HIGH') ? 38 : 64;

        $fuzzy = $this->fuzzy->evaluate(0.92, $impact, $sensitivity, $reversibility);

        if (! $sufficientBalance) {
            $aiRecommendation = 'Recommend DECLINE — Insufficient remaining leave balance (0 days left).';
        } elseif ($anomalyLevel === 'HIGH' && ! $coverageSafe) {
            $aiRecommendation = 'Escalate to HR Admin — High attendance anomaly flag AND department understaffing risk.';
        } elseif ($anomalyLevel === 'HIGH') {
            $aiRecommendation = 'Review Carefully — Employee has repeated lateness anomalies; discuss coaching before approving.';
        } elseif (! $coverageSafe) {
            $aiRecommendation = 'Caution — Approving drops department shift coverage below 60%. Verify cover first.';
        } else {
            $aiRecommendation = 'Recommend APPROVE — Sufficient leave balance, good attendance standing, and safe shift coverage.';
        }

        $assessment = [
            'leave_label' => $leaveLabel,
            'balance_before' => $balanceBefore,
            'sufficient_balance' => $sufficientBalance,
            'late_count' => $lateCount,
            'total_late_minutes' => $totalLateMinutes,
            'absent_count' => $absentCount,
            'anomaly_level' => $anomalyLevel,
            'anomaly_summary' => $anomalySummary,
            'dept_total_staff' => $deptTotalStaff,
            'already_on_leave' => $alreadyOnLeaveCount,
            'available_after' => $availableAfter,
            'coverage_pct' => $coveragePct,
            'coverage_safe' => $coverageSafe,
            'coverage_summary' => $coverageSummary,
            'ai_recommendation' => $aiRecommendation,
            'fuzzy_inputs' => $fuzzy['inputs'],
            'fuzzy_trace' => $fuzzy['fired_rules'],
        ];

        $leaveRequest = LeaveRequest::create([
            'employee_id' => $employee->id,
            'requested_by_user_id' => $user->id,
            'department_id' => $employee->department_id,
            'leave_type' => $leaveType,
            'leave_date' => $dateStr,
            'reason' => $reason,
            'status' => 'pending_review',
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'tier_label' => $fuzzy['tier_label'],
            'ai_assessment' => $assessment,
        ]);

        // Generate & send formal Leave Application Email to HR (afiqazman48@gmail.com)
        $notifyEmail = (string) config('mail.alora_notify_email', 'afiqazman48@gmail.com');
        $reviewUrl = route('leave-requests.show', $leaveRequest);
        $subject = "[ALORA HR] Leave Application #{$leaveRequest->id}: {$employee->full_name} ({$leaveLabel} · {$leaveDate->format('d M Y')})";

        $emailData = [
            'badge' => "ACTION REQUIRED · TIER {$fuzzy['autonomy_tier']}",
            'eyebrow' => 'FORMAL LEAVE APPLICATION · PRE-SCREENED BY ALORA AI',
            'headline' => "{$employee->full_name} Applied for {$leaveLabel}",
            'greeting' => 'Dear HR Admin (Puan Nurul Huda Binti Ismail),',
            'intro' => "{$employee->full_name} ({$employee->employee_code}, {$employee->position} — {$employee->department->name}) has submitted a formal {$leaveLabel} application via the ALORA HR Chatbot. ALORA has automatically cross-checked their leave balance, attendance anomaly history, and shift coverage below.",
            'details' => [
                'Request ID' => "#LR-{$leaveRequest->id}",
                'Applicant' => "{$employee->full_name} ({$employee->employee_code})",
                'Department' => "{$employee->department->name} ({$employee->position})",
                'Leave Type' => $leaveLabel,
                'Requested Date' => $leaveDate->format('l, d M Y'),
                'Reason Stated' => $reason,
                'Current Balance' => "{$balanceBefore} day(s) remaining",
            ],
            'aiBrief' => [
                'Attendance Anomaly Check' => $anomalySummary,
                'Shift Coverage Impact' => $coverageSummary,
                'Mamdani Fuzzy Risk' => number_format($fuzzy['risk_score'], 2)."/100 ({$fuzzy['tier_label']})",
                'AI Recommendation' => $aiRecommendation,
            ],
            'ctaUrl' => $reviewUrl,
            'ctaLabel' => 'Review & Decide in ALORA Dashboard',
        ];

        $emailLog = $this->dispatchWorkflowEmail(
            recipientEmail: $notifyEmail,
            recipientName: 'HR Admin (Puan Nurul Huda)',
            subject: $subject,
            emailData: $emailData,
            leaveRequestId: $leaveRequest->id
        );

        // Pop Live In-App Notifications for HR Admin (and Manager for OPS/ENG awareness)
        $reviewers = User::whereIn('role', [User::ROLE_HR_ADMIN, User::ROLE_MANAGER])
            ->where('id', '!=', $user->id)
            ->get();

        foreach ($reviewers as $reviewer) {
            AppNotification::create([
                'user_id' => $reviewer->id,
                'type' => 'leave_submitted',
                'title' => "New {$leaveLabel} Request: {$employee->full_name}",
                'message' => "{$employee->full_name} requested {$leaveLabel} on {$leaveDate->format('D, d M Y')} ({$reason}). AI Check: {$anomalyLevel} anomaly ({$lateCount} late) · Risk ".number_format($fuzzy['risk_score'], 1).'/100.',
                'action_url' => $reviewUrl,
                'metadata' => [
                    'leave_request_id' => $leaveRequest->id,
                    'anomaly_level' => $anomalyLevel,
                    'risk_score' => $fuzzy['risk_score'],
                ],
            ]);
        }

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'leave_request_submitted',
            'user_role' => $user->role,
            'intent' => 'staff_leave_application',
            'rbac_scope_checked' => 'self_service (Own Leave Request)',
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'status' => 'pending',
            'prompt_text' => $rawPrompt,
            'details' => "Leave Request #{$leaveRequest->id}: {$employee->full_name} applied {$leaveLabel} for {$dateStr}. Anomaly: {$anomalyLevel} ({$lateCount} late). Email {$emailLog->delivery_status} to {$notifyEmail}.",
            'metadata' => [
                'leave_request_id' => $leaveRequest->id,
                'email_log_id' => $emailLog->id,
                'delivery_status' => $emailLog->delivery_status,
            ],
        ]);

        return [
            'leave_request' => $leaveRequest,
            'email_log' => $emailLog,
            'assessment' => $assessment,
            'fuzzy' => $fuzzy,
        ];
    }

    /**
     * HR Admin approves a LeaveRequest:
     * 1. Deducts leave balance (-1) idempotently
     * 2. Logs on_leave in attendance_logs
     * 3. Removes employee's shift on that date & auto-rebalances remaining department shifts
     * 4. Sends Approval Email to afiqazman48@gmail.com + pops notification on Staff dashboard
     */
    public function approveLeaveRequest(LeaveRequest $leaveRequest, User $reviewer, ?string $comment = null): EmailLog
    {
        $leaveRequest->load(['employee.department', 'requestedBy']);
        $employee = $leaveRequest->employee;
        $department = $employee->department;
        $dateStr = $leaveRequest->leave_date->toDateString();
        $leaveLabel = $leaveRequest->leave_type === 'medical' ? 'Medical Leave' : 'Annual Leave';
        $balanceCol = $leaveRequest->leave_type === 'medical' ? 'medical_leave_balance' : 'annual_leave_balance';

        $balanceBefore = (int) $employee->{$balanceCol};
        $rebalancedCount = 0;

        DB::transaction(function () use (
            $leaveRequest,
            $reviewer,
            $comment,
            $employee,
            $department,
            $dateStr,
            $leaveLabel,
            $balanceCol,
            &$balanceBefore,
            &$rebalancedCount
        ): void {
            $existingLog = AttendanceLog::where('employee_id', $employee->id)
                ->whereDate('attendance_date', $dateStr)
                ->first();

            $alreadyOnLeave = $existingLog && $existingLog->status === 'on_leave';
            $balanceAfter = $alreadyOnLeave ? $balanceBefore : max(0, $balanceBefore - 1);

            if (! $alreadyOnLeave && $balanceBefore >= 1) {
                $employee->update([$balanceCol => $balanceAfter]);
            }

            $removedShift = Shift::where('employee_id', $employee->id)
                ->whereDate('shift_date', $dateStr)
                ->first();

            AttendanceLog::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'attendance_date' => $dateStr,
                ],
                [
                    'scheduled_in' => $removedShift?->start_time ?? '08:00:00',
                    'actual_in' => null,
                    'actual_out' => null,
                    'late_minutes' => 0,
                    'status' => 'on_leave',
                    'remarks' => "Approved {$leaveLabel} (#LR-{$leaveRequest->id}) — {$leaveRequest->reason}",
                ]
            );

            // Remove employee's shift and rebalance remaining active department peers
            Shift::where('employee_id', $employee->id)
                ->whereDate('shift_date', $dateStr)
                ->delete();

            $onLeaveIds = AttendanceLog::whereDate('attendance_date', $dateStr)
                ->where('status', 'on_leave')
                ->pluck('employee_id')
                ->all();

            $activePeers = Employee::where('department_id', $department->id)
                ->whereNotIn('id', $onLeaveIds)
                ->orderBy('employee_code')
                ->get();

            $templates = [
                ['type' => 'morning', 'start' => '08:00:00', 'end' => '17:00:00', 'break' => 60],
                ['type' => 'afternoon', 'start' => '13:00:00', 'end' => '22:00:00', 'break' => 60],
            ];

            foreach ($activePeers as $idx => $peer) {
                $tpl = $templates[$idx % count($templates)];
                Shift::updateOrCreate(
                    ['employee_id' => $peer->id, 'shift_date' => $dateStr],
                    [
                        'department_id' => $department->id,
                        'shift_type' => $tpl['type'],
                        'start_time' => $tpl['start'],
                        'end_time' => $tpl['end'],
                        'break_minutes' => $tpl['break'],
                        'status' => 'scheduled',
                        'created_by_user_id' => $reviewer->id,
                        'auto_generated' => true,
                    ]
                );
                $rebalancedCount++;
            }

            $leaveRequest->update([
                'status' => 'approved',
                'reviewed_by_user_id' => $reviewer->id,
                'review_comment' => $comment ?: 'Approved by HR Admin after attendance & coverage verification.',
                'reviewed_at' => now(),
            ]);

            // Mark reviewer's related unread notifications as read
            AppNotification::where('type', 'leave_submitted')
                ->where('is_read', false)
                ->where('action_url', route('leave-requests.show', $leaveRequest))
                ->update(['is_read' => true, 'read_at' => now()]);
        });

        $employee->refresh();
        $balanceAfter = (int) $employee->{$balanceCol};

        // Notify Staff in-app
        AppNotification::create([
            'user_id' => $leaveRequest->requested_by_user_id,
            'type' => 'leave_approved',
            'title' => "{$leaveLabel} Approved ({$leaveRequest->leave_date->format('d M Y')})",
            'message' => "HR Admin ({$reviewer->name}) approved your {$leaveLabel} for {$leaveRequest->leave_date->format('D, d M Y')}. Balance updated: {$balanceBefore} → {$balanceAfter} days. Department shifts auto-rebalanced.",
            'action_url' => route('shifts.index', ['week' => $leaveRequest->leave_date->copy()->startOfWeek(Carbon::MONDAY)->toDateString()]),
            'metadata' => ['leave_request_id' => $leaveRequest->id],
        ]);

        // Send formal Approval Email to afiqazman48@gmail.com
        $notifyEmail = (string) config('mail.alora_notify_email', 'afiqazman48@gmail.com');
        $emailLog = $this->dispatchWorkflowEmail(
            recipientEmail: $notifyEmail,
            recipientName: $employee->full_name,
            subject: "[ALORA HR] APPROVED: {$leaveLabel} for {$employee->full_name} ({$leaveRequest->leave_date->format('d M Y')})",
            emailData: [
                'badge' => 'APPROVED · ROSTER REBALANCED',
                'eyebrow' => 'OFFICIAL LEAVE DECISION NOTICE',
                'headline' => "Your {$leaveLabel} Has Been Approved",
                'greeting' => "Dear {$employee->full_name},",
                'intro' => "Your {$leaveLabel} application (#LR-{$leaveRequest->id}) for {$leaveRequest->leave_date->format('l, d M Y')} has been approved by {$reviewer->name} (HR Admin). Your shift has been marked LEAVE on the Weekly Shift Roster and {$rebalancedCount} teammates have been rebalanced to maintain coverage.",
                'details' => [
                    'Request ID' => "#LR-{$leaveRequest->id}",
                    'Decision' => 'APPROVED',
                    'Reviewed By' => "{$reviewer->name} ({$reviewer->roleLabel()})",
                    'Leave Date' => $leaveRequest->leave_date->format('l, d M Y'),
                    'Updated Balance' => "{$balanceBefore} → {$balanceAfter} day(s)",
                    'HR Remarks' => $leaveRequest->review_comment,
                ],
                'ctaUrl' => route('shifts.index', ['week' => $leaveRequest->leave_date->copy()->startOfWeek(Carbon::MONDAY)->toDateString()]),
                'ctaLabel' => 'View Updated Weekly Shift Roster',
            ],
            leaveRequestId: $leaveRequest->id
        );

        AuditLog::create([
            'user_id' => $reviewer->id,
            'event_type' => 'leave_request_approved',
            'user_role' => $reviewer->role,
            'intent' => 'leave_approval_hitl',
            'rbac_scope_checked' => 'hr_admin (Leave Decision)',
            'risk_score' => $leaveRequest->risk_score,
            'autonomy_tier' => $leaveRequest->autonomy_tier,
            'status' => 'approved',
            'details' => "HR Admin approved Leave Request #{$leaveRequest->id} ({$employee->full_name}, {$dateStr}). Balance {$balanceBefore}→{$balanceAfter}; rebalanced {$rebalancedCount} shifts; email {$emailLog->delivery_status}.",
        ]);

        return $emailLog;
    }

    /**
     * HR Admin rejects a LeaveRequest:
     * Keeps leave balance & shifts untouched, sends Rejection Email + notifies Staff in-app.
     */
    public function rejectLeaveRequest(LeaveRequest $leaveRequest, User $reviewer, string $comment): EmailLog
    {
        $leaveRequest->load(['employee.department', 'requestedBy']);
        $employee = $leaveRequest->employee;
        $leaveLabel = $leaveRequest->leave_type === 'medical' ? 'Medical Leave' : 'Annual Leave';

        $leaveRequest->update([
            'status' => 'rejected',
            'reviewed_by_user_id' => $reviewer->id,
            'review_comment' => $comment,
            'reviewed_at' => now(),
        ]);

        AppNotification::where('type', 'leave_submitted')
            ->where('is_read', false)
            ->where('action_url', route('leave-requests.show', $leaveRequest))
            ->update(['is_read' => true, 'read_at' => now()]);

        // Notify Staff in-app
        AppNotification::create([
            'user_id' => $leaveRequest->requested_by_user_id,
            'type' => 'leave_rejected',
            'title' => "{$leaveLabel} Declined ({$leaveRequest->leave_date->format('d M Y')})",
            'message' => "HR Admin ({$reviewer->name}) declined your {$leaveLabel} for {$leaveRequest->leave_date->format('D, d M Y')}. Reason: {$comment}",
            'action_url' => route('leave-requests.show', $leaveRequest),
            'metadata' => ['leave_request_id' => $leaveRequest->id],
        ]);

        // Send formal Rejection Email to afiqazman48@gmail.com
        $notifyEmail = (string) config('mail.alora_notify_email', 'afiqazman48@gmail.com');
        $emailLog = $this->dispatchWorkflowEmail(
            recipientEmail: $notifyEmail,
            recipientName: $employee->full_name,
            subject: "[ALORA HR] DECLINED: {$leaveLabel} for {$employee->full_name} ({$leaveRequest->leave_date->format('d M Y')})",
            emailData: [
                'badge' => 'DECLINED · BALANCE UNCHANGED',
                'eyebrow' => 'OFFICIAL LEAVE DECISION NOTICE',
                'headline' => "Your {$leaveLabel} Application Was Declined",
                'greeting' => "Dear {$employee->full_name},",
                'intro' => "Your {$leaveLabel} application (#LR-{$leaveRequest->id}) for {$leaveRequest->leave_date->format('l, d M Y')} was not approved following HR review of attendance records and operational shift coverage. Your leave balance and assigned shift remain unchanged.",
                'details' => [
                    'Request ID' => "#LR-{$leaveRequest->id}",
                    'Decision' => 'DECLINED',
                    'Reviewed By' => "{$reviewer->name} ({$reviewer->roleLabel()})",
                    'Leave Date' => $leaveRequest->leave_date->format('l, d M Y'),
                    'HR Reason' => $comment,
                ],
                'ctaUrl' => route('dashboard'),
                'ctaLabel' => 'Open My Dashboard',
            ],
            leaveRequestId: $leaveRequest->id
        );

        AuditLog::create([
            'user_id' => $reviewer->id,
            'event_type' => 'leave_request_rejected',
            'user_role' => $reviewer->role,
            'intent' => 'leave_approval_hitl',
            'rbac_scope_checked' => 'hr_admin (Leave Decision)',
            'risk_score' => $leaveRequest->risk_score,
            'autonomy_tier' => $leaveRequest->autonomy_tier,
            'status' => 'rejected',
            'details' => "HR Admin declined Leave Request #{$leaveRequest->id} ({$employee->full_name}, {$leaveRequest->leave_date->toDateString()}). Reason: {$comment}",
        ]);

        return $emailLog;
    }

    /**
     * Dispatch a formal email when a Tier 2 Attendance Anomaly Coaching Draft is approved.
     */
    public function dispatchCoachingApprovedEmail(ActionRequest $actionRequest, User $reviewer): EmailLog
    {
        $notifyEmail = (string) config('mail.alora_notify_email', 'afiqazman48@gmail.com');
        $flaggedCount = $actionRequest->payload['flagged_count'] ?? count($actionRequest->payload['rows'] ?? []);

        return $this->dispatchWorkflowEmail(
            recipientEmail: $notifyEmail,
            recipientName: 'HR Compliance & Operations',
            subject: "[ALORA HR] Tier 2 Coaching Advisory Approved — Action #{$actionRequest->id}",
            emailData: [
                'badge' => 'TIER 2 APPROVED · COACHING ADVISORY',
                'eyebrow' => 'ATTENDANCE ANOMALY FOLLOW-UP',
                'headline' => $actionRequest->title,
                'greeting' => 'Dear Operations & HR Team,',
                'intro' => "{$reviewer->name} ({$reviewer->roleLabel()}) has reviewed and approved the Tier 2 Attendance Anomaly Coaching Advisory covering {$flaggedCount} flagged staff member(s).",
                'details' => [
                    'Action ID' => "#{$actionRequest->id}",
                    'Approved By' => "{$reviewer->name} ({$reviewer->roleLabel()})",
                    'Fuzzy Risk Score' => number_format((float) $actionRequest->risk_score, 2)."/100 ({$actionRequest->tier_label})",
                    'Review Comment' => $actionRequest->review_comment ?: 'Approved for formal coaching follow-up.',
                ],
                'ctaUrl' => route('actions.show', $actionRequest),
                'ctaLabel' => 'Inspect Full Anomaly Report',
            ],
            actionRequestId: $actionRequest->id
        );
    }

    /**
     * Render, log to MySQL `email_logs`, and send via configured Laravel Mailer (with graceful fail-over).
     *
     * @param  array<string, mixed>  $emailData
     */
    public function dispatchWorkflowEmail(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        array $emailData,
        ?int $leaveRequestId = null,
        ?int $actionRequestId = null
    ): EmailLog {
        $html = view('emails.workflow', $emailData)->render();
        $plainLines = array_filter([
            $emailData['headline'] ?? $subject,
            $emailData['greeting'] ?? '',
            $emailData['intro'] ?? '',
            ! empty($emailData['details']) ? collect($emailData['details'])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n") : '',
            ! empty($emailData['aiBrief']) ? "\nAI Decision Brief:\n".collect($emailData['aiBrief'])->map(fn ($v, $k) => "- {$k}: {$v}")->implode("\n") : '',
        ]);
        $plain = implode("\n\n", $plainLines);

        $driver = (string) config('mail.default', 'log');
        $smtpConfigured = $driver === 'smtp'
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'));

        $emailLog = EmailLog::create([
            'leave_request_id' => $leaveRequestId,
            'action_request_id' => $actionRequestId,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'body_html' => $html,
            'body_text' => $plain,
            'mailer_driver' => $driver,
            'delivery_status' => 'logged_only',
        ]);

        if (! $smtpConfigured) {
            $emailLog->update([
                'error_message' => 'Saved to Email Outbox. Add your Gmail App Password to MAIL_PASSWORD in .env to deliver live to '.$recipientEmail.'.',
            ]);

            return $emailLog;
        }

        try {
            Mail::to($recipientEmail, $recipientName)->send(new AloraWorkflowMail($subject, $emailData));
            $emailLog->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $emailLog->update([
                'delivery_status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        return $emailLog->fresh();
    }

    /**
     * Re-attempt SMTP delivery for a logged email from the Email Outbox.
     */
    public function resendEmailLog(EmailLog $emailLog): EmailLog
    {
        $driver = (string) config('mail.default', 'log');
        $smtpConfigured = $driver === 'smtp'
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'));

        if (! $smtpConfigured) {
            $emailLog->update([
                'delivery_status' => 'logged_only',
                'error_message' => 'Set MAIL_MAILER=smtp, MAIL_USERNAME, and your 16-char Gmail App Password in MAIL_PASSWORD inside .env to send live emails.',
            ]);

            return $emailLog->fresh();
        }

        try {
            Mail::html($emailLog->body_html, function ($message) use ($emailLog): void {
                $message->to($emailLog->recipient_email, $emailLog->recipient_name)
                    ->subject($emailLog->subject);
            });
            $emailLog->update([
                'mailer_driver' => $driver,
                'delivery_status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $emailLog->update([
                'delivery_status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        return $emailLog->fresh();
    }
}
