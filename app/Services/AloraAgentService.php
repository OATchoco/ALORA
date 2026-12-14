<?php

namespace App\Services;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\PolicyDocument;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AloraAgentService
{
    public function __construct(
        private readonly MamdaniFuzzyService $fuzzy,
        private readonly DailyAttendanceSimulationService $attendanceSim,
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    /**
     * Process a user prompt through Pre-Retrieval RBAC -> Intent Routing -> Mamdani Fuzzy Autonomy Control.
     *
     * @return array<string, mixed>
     */
    public function handlePrompt(User $user, string $prompt): array
    {
        $normalized = strtolower(trim($prompt));

        // 1. Intent Detection (deterministic PHP NLP/keyword parser)
        if ($this->matchesAny($normalized, ['salary', 'gaji', 'compensation', 'pay slip', 'payslip', 'how much does', 'earn'])) {
            return $this->handleSalaryQuery($user, $prompt, $normalized);
        }

        if ($this->matchesAny($normalized, ['payroll', 'draft payroll', 'run payroll', 'monthly pay', 'encashment'])) {
            return $this->handlePayrollDraftAction($user, $prompt);
        }

        if ($this->isCancelLeaveAndReschedulePrompt($normalized)) {
            return $this->handleCancelLeaveAndRescheduleAction($user, $prompt, $normalized);
        }

        if ($this->isStaffLeaveApplicationPrompt($normalized)) {
            return $this->handleStaffLeaveApplication($user, $prompt, $normalized);
        }

        if ($this->isLeaveAndReschedulePrompt($normalized)) {
            return $this->handleLeaveAndRescheduleAction($user, $prompt, $normalized);
        }

        if ($this->matchesAny($normalized, ['schedule', 'shift', 'roster', 'break'])) {
            return $this->handleShiftSchedulingAction($user, $prompt, $normalized);
        }

        if ($this->matchesAny($normalized, ['attendance', 'anomal', 'late', 'tardiness', 'punctual'])) {
            return $this->handleAttendanceAnomalyAction($user, $prompt, $normalized);
        }

        if ($this->matchesAny($normalized, ['policy', 'leave', 'annual', 'medical', 'mc', 'probation', 'overtime', 'disciplinary', 'handbook', 'epf', 'socso', 'benefit'])) {
            return $this->handlePolicyRagQuery($user, $prompt, $normalized);
        }

        // General fallback: Pre-retrieval RBAC policy search
        return $this->handlePolicyRagQuery($user, $prompt, $normalized);
    }

    /**
     * Salary lookup — strictly enforces Pre-Retrieval RBAC BEFORE touching employees table.
     */
    private function handleSalaryQuery(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'hr_admin (Compensation & PII)';

        if (! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'salary_lookup',
                'rbac_scope_checked' => $scopeChecked,
                'risk_score' => null,
                'autonomy_tier' => null,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => "Pre-Retrieval RBAC denied {$user->roleLabel()} access to employee compensation records before database query execution.",
                'metadata' => [
                    'allowed_scopes' => $user->allowedPolicyScopes(),
                    'required_scope' => 'hr_admin',
                    'db_query_executed' => false,
                ],
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'salary_lookup',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => "Access Denied (Pre-Retrieval RBAC): Your role ({$user->roleLabel()}) is restricted to scopes ["
                    .implode(', ', $user->allowedPolicyScopes())
                    ."]. Employee compensation records require hr_admin clearance. This request was blocked BEFORE querying MySQL and has been recorded in the audit log.",
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        // HR Admin is authorized — retrieve matching employee(s)
        $employees = Employee::with('department')
            ->get()
            ->filter(function (Employee $emp) use ($normalized): bool {
                $firstName = strtolower(explode(' ', $emp->full_name)[0]);

                return str_contains($normalized, strtolower($emp->full_name))
                    || str_contains($normalized, $firstName)
                    || str_contains($normalized, strtolower($emp->employee_code));
            })
            ->values();

        if ($employees->isEmpty()) {
            $employees = Employee::with('department')->orderBy('employee_code')->take(5)->get();
        }

        $fuzzy = $this->fuzzy->evaluate(0.95, 15, 25, 95);

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'qa_allowed',
            'user_role' => $user->role,
            'intent' => 'salary_lookup',
            'rbac_scope_checked' => $scopeChecked,
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'status' => 'allowed',
            'prompt_text' => $prompt,
            'details' => 'HR Admin retrieved confidential compensation details for '.$employees->count().' employee(s).',
            'metadata' => ['employee_codes' => $employees->pluck('employee_code')->all()],
        ]);

        return [
            'status' => 'allowed',
            'intent' => 'salary_lookup',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => 'Pre-Retrieval RBAC Verified (HR Admin). Retrieved confidential compensation record(s) from MySQL:',
            'table' => [
                'headers' => ['Code', 'Employee', 'Department', 'Position', 'Base Salary (RM)', 'Allowance (RM)'],
                'rows' => $employees->map(fn (Employee $e) => [
                    $e->employee_code,
                    $e->full_name,
                    $e->department->name,
                    $e->position,
                    'RM '.number_format((float) $e->base_salary_rm, 2),
                    'RM '.number_format((float) $e->allowance_rm, 2),
                ])->all(),
            ],
            'citations' => ['POL-COMP-01 (Confidential Compensation Band)'],
            'action_request_id' => null,
        ];
    }

    /**
     * Tier 1 Autonomous Execution: Weekly Shift & Break Scheduling.
     */
    private function handleShiftSchedulingAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'manager / hr_admin (Shift Scheduling)';

        if ($user->isStaff()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'shift_scheduling',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Staff role cannot auto-generate departmental shift rosters.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'shift_scheduling',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Scheduling departmental shifts requires Manager or HR Admin role. Staff accounts can only view policies and personal schedules.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $this->attendanceSim->syncIfDue();

        $department = $this->resolveDepartment($normalized) ?? Department::where('code', 'OPS')->firstOrFail();
        $employees = Employee::where('department_id', $department->id)->orderBy('employee_code')->get();

        // Low risk, high confidence, low sensitivity, high reversibility -> Tier 1 (0-29)
        $fuzzy = $this->fuzzy->evaluate(0.94, 18, 15, 92);

        $nextMonday = Carbon::now()->next(Carbon::MONDAY);
        $shiftTemplates = [
            ['type' => 'morning', 'start' => '08:00:00', 'end' => '17:00:00', 'break' => 60],
            ['type' => 'afternoon', 'start' => '13:00:00', 'end' => '22:00:00', 'break' => 60],
        ];

        $createdRows = [];

        $actionRequest = DB::transaction(function () use ($user, $department, $employees, $fuzzy, $nextMonday, $shiftTemplates, &$createdRows, $prompt) {
            foreach ($employees as $idx => $emp) {
                for ($day = 0; $day < 5; $day++) {
                    $date = $nextMonday->copy()->addDays($day);
                    $tpl = $shiftTemplates[($idx + $day) % count($shiftTemplates)];

                    Shift::updateOrCreate(
                        [
                            'employee_id' => $emp->id,
                            'shift_date' => $date->toDateString(),
                        ],
                        [
                            'department_id' => $department->id,
                            'shift_type' => $tpl['type'],
                            'start_time' => $tpl['start'],
                            'end_time' => $tpl['end'],
                            'break_minutes' => $tpl['break'],
                            'status' => 'scheduled',
                            'created_by_user_id' => $user->id,
                            'auto_generated' => true,
                        ]
                    );

                    if ($day === 0) {
                        $createdRows[] = [
                            $emp->employee_code,
                            $emp->full_name,
                            $date->format('D, d M Y'),
                            ucfirst($tpl['type']),
                            substr($tpl['start'], 0, 5).' - '.substr($tpl['end'], 0, 5),
                            $tpl['break'].' min',
                        ];
                    }
                }
            }

            $req = ActionRequest::create([
                'requested_by_user_id' => $user->id,
                'department_id' => $department->id,
                'action_type' => 'shift_scheduling',
                'title' => "Weekly Shift Roster — {$department->name} (Week of {$nextMonday->format('d M Y')})",
                'summary' => 'Auto-scheduled '.($employees->count() * 5)." weekday shifts across {$employees->count()} {$department->name} staff with 60-minute statutory breaks.",
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'tier_label' => $fuzzy['tier_label'],
                'status' => 'auto_executed',
                'fuzzy_inputs' => $fuzzy['inputs'],
                'fuzzy_trace' => $fuzzy['fired_rules'],
                'payload' => [
                    'department' => $department->name,
                    'week_start' => $nextMonday->toDateString(),
                    'shifts_committed' => $employees->count() * 5,
                    'preview' => $createdRows,
                ],
                'reviewed_by_user_id' => $user->id,
                'reviewed_at' => now(),
                'review_comment' => 'Auto-executed under Tier 1 Fuzzy Autonomy.',
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $req->id,
                'event_type' => 'tier1_auto_executed',
                'user_role' => $user->role,
                'intent' => 'shift_scheduling',
                'rbac_scope_checked' => 'manager / hr_admin (Shift Scheduling)',
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'status' => 'executed',
                'prompt_text' => $prompt,
                'details' => "Tier 1 Auto-Executed: Committed ".($employees->count() * 5)." shifts for {$department->name} to `shifts` table.",
                'metadata' => ['department_id' => $department->id, 'shifts_count' => $employees->count() * 5],
            ]);

            return $req;
        });

        return [
            'status' => 'tier1_auto_executed',
            'intent' => 'shift_scheduling',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Tier 1 Autonomous Execution Complete: Scheduled ".($employees->count() * 5)." weekday shifts for {$department->name} (week starting {$nextMonday->format('d M Y')}) and committed directly to MySQL shifts table. Sample Monday assignments:",
            'table' => [
                'headers' => ['Code', 'Employee', 'Start Date', 'Shift', 'Hours', 'Break'],
                'rows' => $createdRows,
            ],
            'citations' => ['POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'action_request_id' => $actionRequest->id,
            'roster_week' => $nextMonday->toDateString(),
            'roster_label' => "Open Next Week's Roster Board",
        ];
    }

    /**
     * Tier 1 Autonomous Execution: Record employee leave for a specific date and rebalance department shifts that day.
     */
    private function handleLeaveAndRescheduleAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'manager / hr_admin (Leave & Shift Reschedule)';

        if ($user->isStaff()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Staff role cannot record leave deductions or reschedule departmental shifts.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Recording employee leave and rescheduling departmental shifts requires Manager or HR Admin clearance. This request was blocked before querying or updating MySQL.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $employee = $this->resolveEmployeeFromPrompt($normalized);
        $targetDate = $this->resolveTargetDateFromPrompt($normalized);

        if (! $employee || ! $targetDate) {
            return [
                'status' => 'allowed',
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => $this->fuzzy->evaluate(0.45, 20, 15, 90),
                'message' => 'I could not identify both the employee and the exact date to reschedule. Please specify both, for example: "On 18 December Tan Wei Ming will take an annual leave, redo the scheduling for that day".',
                'table' => null,
                'citations' => ['POL-SHIFT-01 (Standard Shift & Break Guidelines)', 'POL-LEAVE-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $leaveType = $this->detectLeaveType($normalized);
        $balanceCol = $leaveType === 'medical' ? 'medical_leave_balance' : 'annual_leave_balance';
        $leaveLabel = $leaveType === 'medical' ? 'Medical Leave' : 'Annual Leave';
        $dateStr = $targetDate->toDateString();

        // High confidence, single-day localized impact, low sensitivity, high reversibility -> Tier 1 Auto
        $fuzzy = $this->fuzzy->evaluate(0.93, 22, 20, 88);

        $existingLog = AttendanceLog::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        $alreadyOnLeave = $existingLog && $existingLog->status === 'on_leave';

        if (! $alreadyOnLeave && (int) $employee->{$balanceCol} < 1) {
            return [
                'status' => 'allowed',
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => $fuzzy,
                'message' => "Cannot record {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}: remaining {$leaveLabel} balance is 0 days.",
                'table' => null,
                'citations' => ['POL-LEAVE-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $department = $employee->department;
        $balanceBefore = (int) $employee->{$balanceCol};
        $balanceAfter = $alreadyOnLeave ? $balanceBefore : max(0, $balanceBefore - 1);
        $scheduleRows = [];
        $rebalancedCount = 0;

        $actionRequest = DB::transaction(function () use (
            $user,
            $employee,
            $department,
            $targetDate,
            $dateStr,
            $leaveType,
            $leaveLabel,
            $balanceCol,
            $alreadyOnLeave,
            $balanceBefore,
            $balanceAfter,
            $fuzzy,
            $prompt,
            &$scheduleRows,
            &$rebalancedCount
        ) {
            if (! $alreadyOnLeave) {
                $employee->update([$balanceCol => $balanceAfter]);
            }

            // Capture previous shift (if any) and remove employee's shift for that day
            $removedShift = Shift::where('employee_id', $employee->id)
                ->whereDate('shift_date', $dateStr)
                ->first();

            $scheduledIn = $removedShift?->start_time ?? '08:00:00';

            // Record on_leave status in attendance_logs
            AttendanceLog::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'attendance_date' => $dateStr,
                ],
                [
                    'scheduled_in' => $scheduledIn,
                    'actual_in' => null,
                    'actual_out' => null,
                    'late_minutes' => 0,
                    'status' => 'on_leave',
                    'remarks' => "{$leaveLabel} — rescheduled via ALORA",
                ]
            );

            $prevShiftNote = $removedShift
                ? ucfirst($removedShift->shift_type).' ('.substr($removedShift->start_time, 0, 5).'–'.substr($removedShift->end_time, 0, 5).') removed'
                : 'No prior shift';

            Shift::where('employee_id', $employee->id)
                ->whereDate('shift_date', $dateStr)
                ->delete();

            $scheduleRows[] = [
                $employee->employee_code,
                $employee->full_name,
                'ON LEAVE ('.ucfirst($leaveType).')',
                '—',
                "{$balanceBefore} → {$balanceAfter} days",
                $alreadyOnLeave ? 'Already on leave (no double deduction)' : $prevShiftNote,
            ];

            // Rebalance remaining active staff in the same department for that specific day
            $onLeaveEmployeeIds = AttendanceLog::whereDate('attendance_date', $dateStr)
                ->where('status', 'on_leave')
                ->pluck('employee_id')
                ->all();

            $activePeers = Employee::where('department_id', $department->id)
                ->whereNotIn('id', $onLeaveEmployeeIds)
                ->orderBy('employee_code')
                ->get();

            $shiftTemplates = [
                ['type' => 'morning', 'start' => '08:00:00', 'end' => '17:00:00', 'break' => 60],
                ['type' => 'afternoon', 'start' => '13:00:00', 'end' => '22:00:00', 'break' => 60],
            ];

            foreach ($activePeers as $idx => $peer) {
                $tpl = $shiftTemplates[$idx % count($shiftTemplates)];

                Shift::updateOrCreate(
                    [
                        'employee_id' => $peer->id,
                        'shift_date' => $dateStr,
                    ],
                    [
                        'department_id' => $department->id,
                        'shift_type' => $tpl['type'],
                        'start_time' => $tpl['start'],
                        'end_time' => $tpl['end'],
                        'break_minutes' => $tpl['break'],
                        'status' => 'scheduled',
                        'created_by_user_id' => $user->id,
                        'auto_generated' => true,
                    ]
                );

                $rebalancedCount++;
                $scheduleRows[] = [
                    $peer->employee_code,
                    $peer->full_name,
                    ucfirst($tpl['type']).' Shift',
                    substr($tpl['start'], 0, 5).'–'.substr($tpl['end'], 0, 5),
                    '8h (60m break)',
                    'Rebalanced coverage',
                ];
            }

            $req = ActionRequest::create([
                'requested_by_user_id' => $user->id,
                'department_id' => $department->id,
                'action_type' => 'leave_and_reschedule',
                'title' => "{$leaveLabel} & Shift Rebalance — {$employee->full_name} ({$targetDate->format('d M Y')})",
                'summary' => "Recorded {$leaveLabel} for {$employee->full_name} on {$targetDate->format('D, d M Y')} (balance {$balanceBefore}→{$balanceAfter} days), removed their shift, and rebalanced {$rebalancedCount} {$department->name} staff.",
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'tier_label' => $fuzzy['tier_label'],
                'status' => 'auto_executed',
                'fuzzy_inputs' => $fuzzy['inputs'],
                'fuzzy_trace' => $fuzzy['fired_rules'],
                'payload' => [
                    'employee_code' => $employee->employee_code,
                    'employee_name' => $employee->full_name,
                    'department' => $department->name,
                    'target_date' => $dateStr,
                    'leave_type' => $leaveType,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'rebalanced_staff_count' => $rebalancedCount,
                    'preview' => $scheduleRows,
                ],
                'reviewed_by_user_id' => $user->id,
                'reviewed_at' => now(),
                'review_comment' => 'Auto-executed under Tier 1 Fuzzy Autonomy.',
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $req->id,
                'event_type' => 'tier1_auto_executed',
                'user_role' => $user->role,
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => 'manager / hr_admin (Leave & Shift Reschedule)',
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'status' => 'executed',
                'prompt_text' => $prompt,
                'details' => "Tier 1 Auto-Executed: Logged {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$dateStr} ({$balanceBefore}→{$balanceAfter} days) and rebalanced {$rebalancedCount} {$department->name} shifts.",
                'metadata' => [
                    'employee_id' => $employee->id,
                    'target_date' => $dateStr,
                    'leave_type' => $leaveType,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                ],
            ]);

            return $req;
        });

        $deductionNote = $alreadyOnLeave
            ? "{$employee->full_name} was already marked on leave for {$targetDate->format('D, d M Y')}, so leave balance stayed at {$balanceAfter} days (no double deduction)."
            : "{$leaveLabel} balance updated from {$balanceBefore} → {$balanceAfter} days.";

        return [
            'status' => 'tier1_auto_executed',
            'intent' => 'leave_and_reschedule',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Tier 1 Autonomous Execution Complete: Recorded {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}, removed their shift, and rebalanced {$rebalancedCount} remaining {$department->name} staff across Morning & Afternoon coverage.\n{$deductionNote}",
            'table' => [
                'headers' => ['Code', 'Employee', 'Assignment', 'Hours', 'Leave / Net', 'Action Taken'],
                'rows' => $scheduleRows,
            ],
            'citations' => ['POL-LEAVE-01 (Annual & Medical Leave Policy)', 'POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'action_request_id' => $actionRequest->id,
            'roster_week' => $targetDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'roster_label' => 'Open '.$targetDate->format('d M').' Roster Board',
        ];
    }

    /**
     * Tier 1 Autonomous Execution: Cancel an employee's leave on a specific date, refund leave balance (+1), and reschedule shifts.
     */
    private function handleCancelLeaveAndRescheduleAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'manager / hr_admin (Leave Cancel & Reschedule)';

        if ($user->isStaff()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Staff role cannot cancel leave balances or reschedule departmental shifts.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Cancelling leave records and rescheduling departmental shifts requires Manager or HR Admin clearance. This request was blocked before querying or updating MySQL.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $employee = $this->resolveEmployeeFromPrompt($normalized);
        $targetDate = $this->resolveTargetDateFromPrompt($normalized);

        if (! $employee || ! $targetDate) {
            return [
                'status' => 'allowed',
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => $this->fuzzy->evaluate(0.45, 20, 15, 90),
                'message' => 'Please specify both the employee and the date to cancel leave for, e.g.: "Cancel the leave for Tan Wei Ming on 18 December and reschedule the shift".',
                'table' => null,
                'citations' => ['POL-LEAVE-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $dateStr = $targetDate->toDateString();
        $existingLeave = AttendanceLog::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->where('status', 'on_leave')
            ->first();

        $fuzzy = $this->fuzzy->evaluate(0.94, 20, 18, 90);

        if (! $existingLeave) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'qa_allowed',
                'user_role' => $user->role,
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'status' => 'allowed',
                'prompt_text' => $prompt,
                'details' => "No active on_leave record found for {$employee->full_name} on {$dateStr}; balance unchanged.",
            ]);

            return [
                'status' => 'allowed',
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => $fuzzy,
                'message' => "No active leave record was found for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}. Their Annual Leave balance remains unchanged at {$employee->annual_leave_balance} days (no duplicate refund applied).",
                'table' => null,
                'citations' => ['POL-LEAVE-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $remarksLower = strtolower((string) $existingLeave->remarks);
        $leaveType = (str_contains($remarksLower, 'medical') || $this->detectLeaveType($normalized) === 'medical')
            ? 'medical'
            : 'annual';
        $balanceCol = $leaveType === 'medical' ? 'medical_leave_balance' : 'annual_leave_balance';
        $leaveLabel = $leaveType === 'medical' ? 'Medical Leave' : 'Annual Leave';

        $department = $employee->department;
        $balanceBefore = (int) $employee->{$balanceCol};
        $balanceAfter = $balanceBefore + 1;
        $scheduleRows = [];
        $rescheduledCount = 0;

        $actionRequest = DB::transaction(function () use (
            $user,
            $employee,
            $department,
            $existingLeave,
            $targetDate,
            $dateStr,
            $leaveType,
            $leaveLabel,
            $balanceCol,
            $balanceBefore,
            $balanceAfter,
            $fuzzy,
            $prompt,
            &$scheduleRows,
            &$rescheduledCount
        ) {
            // 1. Add back +1 leave day
            $employee->update([$balanceCol => $balanceAfter]);

            // 2. Remove the on_leave attendance record for that date
            $existingLeave->delete();

            // 3. Rebalance full active department team (now including the returned employee)
            $stillOnLeaveIds = AttendanceLog::whereDate('attendance_date', $dateStr)
                ->where('status', 'on_leave')
                ->pluck('employee_id')
                ->all();

            $activeTeam = Employee::where('department_id', $department->id)
                ->whereNotIn('id', $stillOnLeaveIds)
                ->orderBy('employee_code')
                ->get();

            $shiftTemplates = [
                ['type' => 'morning', 'start' => '08:00:00', 'end' => '17:00:00', 'break' => 60],
                ['type' => 'afternoon', 'start' => '13:00:00', 'end' => '22:00:00', 'break' => 60],
            ];

            foreach ($activeTeam as $idx => $member) {
                $tpl = $shiftTemplates[$idx % count($shiftTemplates)];

                Shift::updateOrCreate(
                    [
                        'employee_id' => $member->id,
                        'shift_date' => $dateStr,
                    ],
                    [
                        'department_id' => $department->id,
                        'shift_type' => $tpl['type'],
                        'start_time' => $tpl['start'],
                        'end_time' => $tpl['end'],
                        'break_minutes' => $tpl['break'],
                        'status' => 'scheduled',
                        'created_by_user_id' => $user->id,
                        'auto_generated' => true,
                    ]
                );

                $rescheduledCount++;
                $isReturned = $member->id === $employee->id;

                $scheduleRows[] = [
                    $member->employee_code,
                    $member->full_name,
                    ucfirst($tpl['type']).' Shift',
                    substr($tpl['start'], 0, 5).'–'.substr($tpl['end'], 0, 5),
                    $isReturned ? "{$balanceBefore} → {$balanceAfter} days (+1)" : '8h (60m break)',
                    $isReturned ? 'Leave cancelled & restored to roster' : 'Rebalanced coverage',
                ];
            }

            $req = ActionRequest::create([
                'requested_by_user_id' => $user->id,
                'department_id' => $department->id,
                'action_type' => 'leave_cancel_and_reschedule',
                'title' => "Cancel {$leaveLabel} & Reschedule — {$employee->full_name} ({$targetDate->format('d M Y')})",
                'summary' => "Cancelled {$leaveLabel} for {$employee->full_name} on {$targetDate->format('D, d M Y')}, restored balance ({$balanceBefore}→{$balanceAfter} days), and rescheduled {$rescheduledCount} {$department->name} staff.",
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'tier_label' => $fuzzy['tier_label'],
                'status' => 'auto_executed',
                'fuzzy_inputs' => $fuzzy['inputs'],
                'fuzzy_trace' => $fuzzy['fired_rules'],
                'payload' => [
                    'employee_code' => $employee->employee_code,
                    'employee_name' => $employee->full_name,
                    'department' => $department->name,
                    'target_date' => $dateStr,
                    'leave_type' => $leaveType,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'rescheduled_staff_count' => $rescheduledCount,
                    'preview' => $scheduleRows,
                ],
                'reviewed_by_user_id' => $user->id,
                'reviewed_at' => now(),
                'review_comment' => 'Auto-executed under Tier 1 Fuzzy Autonomy.',
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $req->id,
                'event_type' => 'tier1_auto_executed',
                'user_role' => $user->role,
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => 'manager / hr_admin (Leave Cancel & Reschedule)',
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'status' => 'executed',
                'prompt_text' => $prompt,
                'details' => "Tier 1 Auto-Executed: Cancelled {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$dateStr}, restored balance {$balanceBefore}→{$balanceAfter} days, and rescheduled {$rescheduledCount} {$department->name} shifts.",
                'metadata' => [
                    'employee_id' => $employee->id,
                    'target_date' => $dateStr,
                    'leave_type' => $leaveType,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                ],
            ]);

            return $req;
        });

        return [
            'status' => 'tier1_auto_executed',
            'intent' => 'leave_cancel_and_reschedule',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Tier 1 Autonomous Execution Complete: Cancelled {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}, added back +1 day to {$leaveLabel} balance ({$balanceBefore} → {$balanceAfter} days), and rescheduled {$rescheduledCount} {$department->name} staff for full shift coverage.",
            'table' => [
                'headers' => ['Code', 'Employee', 'Assignment', 'Hours', 'Leave / Net', 'Action Taken'],
                'rows' => $scheduleRows,
            ],
            'citations' => ['POL-LEAVE-01 (Annual & Medical Leave Policy)', 'POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'action_request_id' => $actionRequest->id,
            'roster_week' => $targetDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'roster_label' => 'Open '.$targetDate->format('d M').' Roster Board',
        ];
    }

    /**
     * Tier 2 Draft for Approval: Attendance Anomaly Detection.
     */
    private function handleAttendanceAnomalyAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'manager / hr_admin (Attendance Monitoring)';

        if ($user->isStaff()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'attendance_anomaly_detection',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Staff role cannot inspect departmental attendance anomaly reports.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'attendance_anomaly_detection',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Departmental attendance anomaly reports are restricted to Manager and HR Admin roles.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $this->attendanceSim->syncIfDue();

        $department = $this->resolveDepartment($normalized) ?? Department::where('code', 'OPS')->firstOrFail();

        $lateStats = AttendanceLog::query()
            ->selectRaw('employee_id, COUNT(*) as late_count, SUM(late_minutes) as total_late_minutes, MAX(attendance_date) as last_late_date')
            ->where('status', 'late')
            ->whereHas('employee', fn ($q) => $q->where('department_id', $department->id))
            ->groupBy('employee_id')
            ->havingRaw('COUNT(*) >= 2')
            ->with('employee')
            ->get();

        // Moderate impact, moderate sensitivity, moderate reversibility -> Tier 2 (30-59)
        $fuzzy = $this->fuzzy->evaluate(0.88, 48, 52, 60);

        $rows = $lateStats->map(function ($row) {
            $severity = $row->late_count >= 3 ? 'High (Formal Coaching)' : 'Moderate (Verbal Reminder)';

            return [
                $row->employee->employee_code,
                $row->employee->full_name,
                $row->employee->position,
                $row->late_count.' times',
                $row->total_late_minutes.' mins',
                $severity,
            ];
        })->all();

        $actionRequest = ActionRequest::create([
            'requested_by_user_id' => $user->id,
            'department_id' => $department->id,
            'action_type' => 'attendance_anomaly_report',
            'title' => "Attendance Anomaly Draft — {$department->name} ({$lateStats->count()} Staff Flagged)",
            'summary' => "Detected {$lateStats->count()} employee(s) in {$department->name} with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.",
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'tier_label' => $fuzzy['tier_label'],
            'status' => 'pending_approval',
            'fuzzy_inputs' => $fuzzy['inputs'],
            'fuzzy_trace' => $fuzzy['fired_rules'],
            'payload' => [
                'department' => $department->name,
                'flagged_count' => $lateStats->count(),
                'headers' => ['Code', 'Employee', 'Position', 'Late Count', 'Total Late', 'Recommended Action'],
                'rows' => $rows,
            ],
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action_request_id' => $actionRequest->id,
            'event_type' => 'tier2_draft_created',
            'user_role' => $user->role,
            'intent' => 'attendance_anomaly_detection',
            'rbac_scope_checked' => $scopeChecked,
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'status' => 'pending',
            'prompt_text' => $prompt,
            'details' => "Tier 2 Draft Created (Action #{$actionRequest->id}): Flagged {$lateStats->count()} employee(s) in {$department->name} for approval.",
            'metadata' => ['flagged_count' => $lateStats->count()],
        ]);

        return [
            'status' => 'tier2_draft_created',
            'intent' => 'attendance_anomaly_detection',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Tier 2 Draft for Approval (Action #{$actionRequest->id}): Detected {$lateStats->count()} repeated-lateness anomaly(ies) in {$department->name}. No warning emails were sent automatically — please review and approve/reject in the Dashboard HITL Queue.",
            'table' => [
                'headers' => ['Code', 'Employee', 'Position', 'Late Count', 'Total Late', 'Recommended Action'],
                'rows' => $rows,
            ],
            'citations' => ['POL-ATT-02 (Attendance & Repeated Lateness Protocol)'],
            'action_request_id' => $actionRequest->id,
        ];
    }

    /**
     * Tier 3 Human-Only Escalation (HITL): Monthly Payroll Spreadsheet Drafting.
     * NEVER auto-disburses; locks draft in HR Admin HITL approval queue.
     */
    private function handlePayrollDraftAction(User $user, string $prompt): array
    {
        $scopeChecked = 'hr_admin (Payroll Processing)';

        if (! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'payroll_drafting',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => "Pre-Retrieval RBAC blocked {$user->roleLabel()} from drafting monthly payroll.",
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'payroll_drafting',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => "Access Denied (Pre-Retrieval RBAC): Payroll drafting is strictly restricted to hr_admin. Your role ({$user->roleLabel()}) cannot access payroll calculation tools. Logged to audit trail.",
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        // High impact, high sensitivity, low reversibility -> Tier 3 (60-100)
        $fuzzy = $this->fuzzy->evaluate(0.92, 92, 95, 15);
        $payPeriod = Carbon::now()->format('Y-m');
        $employees = Employee::with('department')->orderBy('employee_code')->get();

        $previewRows = [];
        $totalNet = 0.0;

        $actionRequest = DB::transaction(function () use ($user, $fuzzy, $payPeriod, $employees, &$previewRows, &$totalNet, $prompt) {
            $req = ActionRequest::create([
                'requested_by_user_id' => $user->id,
                'department_id' => null,
                'action_type' => 'payroll_draft',
                'title' => "Monthly Payroll Draft — {$payPeriod} ({$employees->count()} Employees)",
                'summary' => "Calculated simulated RM payroll draft (Base + Allowance + Leave Encashment - EPF 11% - SOCSO - Late Deductions) for {$employees->count()} employees. Locked in Tier 3 HITL queue — NO payment disbursement executed.",
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'tier_label' => $fuzzy['tier_label'],
                'status' => 'pending_hitl',
                'fuzzy_inputs' => $fuzzy['inputs'],
                'fuzzy_trace' => $fuzzy['fired_rules'],
                'payload' => [],
            ]);

            foreach ($employees as $emp) {
                $base = (float) $emp->base_salary_rm;
                $allowance = (float) $emp->allowance_rm;
                // Simulated leave encashment for unused leave > 14 days
                $extraLeave = max(0, $emp->annual_leave_balance - 14);
                $encashment = round($extraLeave * ($base / 26), 2);
                $epf = round($base * 0.11, 2);
                $socso = 19.75;

                $lateMinutes = (int) AttendanceLog::where('employee_id', $emp->id)
                    ->where('status', 'late')
                    ->sum('late_minutes');
                $lateDeduction = $lateMinutes >= 60 ? round(($lateMinutes / 60) * 15.0, 2) : 0.00;

                $net = round($base + $allowance + $encashment - $epf - $socso - $lateDeduction, 2);
                $totalNet += $net;

                PayrollDraft::create([
                    'employee_id' => $emp->id,
                    'action_request_id' => $req->id,
                    'pay_period' => $payPeriod,
                    'base_salary_rm' => $base,
                    'allowance_rm' => $allowance,
                    'leave_encashment_rm' => $encashment,
                    'epf_deduction_rm' => $epf,
                    'socso_deduction_rm' => $socso,
                    'late_deduction_rm' => $lateDeduction,
                    'net_salary_rm' => $net,
                    'status' => 'draft_pending_hitl',
                ]);

                $previewRows[] = [
                    $emp->employee_code,
                    $emp->full_name,
                    'RM '.number_format($base, 2),
                    'RM '.number_format($allowance + $encashment, 2),
                    '-RM '.number_format($epf, 2),
                    '-RM '.number_format($socso, 2),
                    $lateDeduction > 0 ? '-RM '.number_format($lateDeduction, 2) : 'RM 0.00',
                    'RM '.number_format($net, 2),
                ];
            }

            $req->update([
                'payload' => [
                    'pay_period' => $payPeriod,
                    'employee_count' => $employees->count(),
                    'total_net_rm' => round($totalNet, 2),
                    'headers' => ['Code', 'Employee', 'Base (RM)', 'Allow + Encash', 'EPF (11%)', 'SOCSO (RM)', 'Late Ded. (RM)', 'Net Draft (RM)'],
                    'rows' => $previewRows,
                ],
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $req->id,
                'event_type' => 'tier3_hitl_escalated',
                'user_role' => $user->role,
                'intent' => 'payroll_drafting',
                'rbac_scope_checked' => 'hr_admin (Payroll Processing)',
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'status' => 'pending',
                'prompt_text' => $prompt,
                'details' => "Tier 3 HITL Escalation (Action #{$req->id}): Drafted {$payPeriod} payroll totaling RM ".number_format($totalNet, 2).'. Locked for HR Admin approval.',
                'metadata' => ['pay_period' => $payPeriod, 'total_net_rm' => round($totalNet, 2)],
            ]);

            return $req;
        });

        return [
            'status' => 'tier3_hitl_escalated',
            'intent' => 'payroll_drafting',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Tier 3 Human-Only Escalation (Action #{$actionRequest->id}): Simulated payroll draft for {$payPeriod} (Total Net: RM ".number_format($totalNet, 2).") has been saved to payroll_drafts and LOCKED in the HR Admin HITL Queue. ALORA never executes live payment disbursement.",
            'table' => [
                'headers' => ['Code', 'Employee', 'Base (RM)', 'Allow + Encash', 'EPF (11%)', 'SOCSO (RM)', 'Late Ded. (RM)', 'Net Draft (RM)'],
                'rows' => array_slice($previewRows, 0, 8),
            ],
            'citations' => ['POL-PAY-01 (Monthly Payroll & Statutory Deduction SOP)'],
            'action_request_id' => $actionRequest->id,
        ];
    }

    /**
     * Pre-Retrieval RBAC-Filtered RAG Policy Q&A.
     * Filters `policy_documents.access_scope` INSIDE the MySQL WHERE clause BEFORE ranking results.
     */
    private function handlePolicyRagQuery(User $user, string $prompt, string $normalized): array
    {
        $allowedScopes = $user->allowedPolicyScopes();
        $scopeChecked = implode(', ', $allowedScopes);

        // Pre-retrieval MySQL filtering by access_scope
        $candidates = PolicyDocument::whereIn('access_scope', $allowedScopes)->get();

        $terms = array_values(array_filter(
            preg_split('/[^a-z0-9]+/', $normalized) ?: [],
            fn (string $w) => strlen($w) >= 3 && ! in_array($w, ['what', 'the', 'for', 'how', 'show', 'about', 'can', 'does', 'this', 'that', 'with'], true)
        ));

        $scored = $candidates->map(function (PolicyDocument $doc) use ($terms): array {
            $haystack = strtolower($doc->title.' '.$doc->category.' '.$doc->keywords.' '.$doc->content);
            $score = 0;
            foreach ($terms as $term) {
                if (str_contains(strtolower($doc->title.' '.$doc->keywords), $term)) {
                    $score += 3;
                } elseif (str_contains($haystack, $term)) {
                    $score += 1;
                }
            }

            return ['doc' => $doc, 'score' => $score];
        })->sortByDesc('score')->values();

        $top = $scored->first();

        // Check if user asked for a restricted policy topic that didn't appear in their allowed scopes
        if (! $top || $top['score'] === 0) {
            $restrictedHit = PolicyDocument::whereNotIn('access_scope', $allowedScopes)
                ->get()
                ->first(function (PolicyDocument $doc) use ($terms): bool {
                    $haystack = strtolower($doc->title.' '.$doc->keywords);
                    foreach ($terms as $term) {
                        if (str_contains($haystack, $term)) {
                            return true;
                        }
                    }

                    return false;
                });

            if ($restrictedHit) {
                AuditLog::create([
                    'user_id' => $user->id,
                    'event_type' => 'rbac_blocked',
                    'user_role' => $user->role,
                    'intent' => 'policy_qa',
                    'rbac_scope_checked' => $scopeChecked,
                    'status' => 'blocked',
                    'prompt_text' => $prompt,
                    'details' => "Pre-Retrieval RBAC excluded restricted policy scope (`{$restrictedHit->access_scope}`) for {$user->roleLabel()}.",
                ]);

                return [
                    'status' => 'rbac_blocked',
                    'intent' => 'policy_qa',
                    'rbac_scope_checked' => $scopeChecked,
                    'rbac_allowed' => false,
                    'fuzzy' => null,
                    'message' => "Access Denied (Pre-Retrieval RBAC): The requested HR policy document is outside your permitted scopes [{$scopeChecked}] and was filtered out before retrieval.",
                    'table' => null,
                    'citations' => [],
                    'action_request_id' => null,
                ];
            }

            // Default helpful guidance with public leave policy fallback
            $topDoc = $candidates->first();
        } else {
            $topDoc = $top['doc'];
        }

        $fuzzy = $this->fuzzy->evaluate(0.95, 10, 10, 98);

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'qa_allowed',
            'user_role' => $user->role,
            'intent' => 'policy_qa',
            'rbac_scope_checked' => $scopeChecked,
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'status' => 'allowed',
            'prompt_text' => $prompt,
            'details' => "Answered policy Q&A citing {$topDoc->code} ({$topDoc->access_scope} scope).",
            'metadata' => ['policy_code' => $topDoc->code, 'access_scope' => $topDoc->access_scope],
        ]);

        return [
            'status' => 'allowed',
            'intent' => 'policy_qa',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "{$topDoc->title} [{$topDoc->code} — Scope: {$topDoc->access_scope}]\n\n{$topDoc->content}",
            'table' => null,
            'citations' => ["{$topDoc->code}: {$topDoc->title} (Scope: {$topDoc->access_scope})"],
            'action_request_id' => null,
        ];
    }

    private function isCancelLeaveAndReschedulePrompt(string $normalized): bool
    {
        $hasCancel = $this->matchesAny($normalized, ['cancel', 'revert', 'revoke', 'undo', 'remove', 'batal', 'batalkan']);
        $hasLeave = $this->matchesAny($normalized, ['leave', 'cuti', 'mc', 'annual', 'medical']);

        return $hasCancel && $hasLeave;
    }

    private function isStaffLeaveApplicationPrompt(string $normalized): bool
    {
        $hasLeave = $this->matchesAny($normalized, [
            'annual leave', 'medical leave', 'sick leave', 'leave', 'cuti',
        ]) || preg_match('/\bmc\b/', $normalized) === 1;

        if (! $hasLeave) {
            return false;
        }

        // If the prompt explicitly asks to redo/reschedule shifts (Manager/HR scheduling command), let leave_and_reschedule handle it
        if ($this->matchesAny($normalized, ['redo', 'reschedule', 'rescheduled', 'scheduling', 'roster'])) {
            return false;
        }

        return $this->matchesAny($normalized, [
            'apply', 'applying', 'request', 'submit', 'mohon', 'memohon',
            'i want to take', 'i need to take', 'can i take', 'want to apply', 'nak cuti', 'minta cuti',
        ]);
    }

    /**
     * Closed-Loop Employee Leave Application Workflow:
     * Staff applies via Chat -> 3-Factor AI Attendance/Coverage Brief + Dynamic Fuzzy Risk
     * -> Formal Email to HR (afiqazman48@gmail.com) -> Pop-up Notification in HR Dashboard -> HR Approves/Rejects.
     */
    private function handleStaffLeaveApplication(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'self_service (Own Leave Application)';
        $employee = $user->employee()->with('department')->first();

        if (! $employee) {
            return [
                'status' => 'allowed',
                'intent' => 'staff_leave_application',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => null,
                'message' => 'Your user account is not linked to an employee profile in MySQL yet. Please ask HR Admin to link your employee record.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $leaveDate = $this->resolveTargetDateFromPrompt($normalized);
        if (! $leaveDate) {
            return [
                'status' => 'allowed',
                'intent' => 'staff_leave_application',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => $this->fuzzy->evaluate(0.50, 20, 20, 90),
                'message' => 'Please include the exact date for your leave application, for example: "I want to apply annual leave on 18 December due to family matters".',
                'table' => null,
                'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $leaveType = $this->detectLeaveType($normalized);
        $reason = $this->extractLeaveReason($prompt);

        $result = $this->leaveWorkflow->submitLeaveApplication(
            $user,
            $employee,
            $leaveDate,
            $leaveType,
            $reason,
            $prompt
        );

        $lr = $result['leave_request'];
        $email = $result['email_log'];
        $a = $result['assessment'];
        $fuzzy = $result['fuzzy'];

        $emailStatusLabel = $email->delivery_status === 'sent'
            ? "Sent live via Gmail SMTP → {$email->recipient_email}"
            : "Logged in Email Outbox → {$email->recipient_email} (add MAIL_PASSWORD in .env for live Gmail)";

        return [
            'status' => 'leave_submitted',
            'intent' => 'staff_leave_application',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Leave Application #LR-{$lr->id} Submitted & Dispatched to HR!\n"
                ."ALORA has pre-screened your request against your leave balance, attendance anomaly history, and {$employee->department->name} shift coverage, generated a formal HR email to {$email->recipient_email}, and popped a live notification in the HR Admin dashboard for review.",
            'table' => [
                'headers' => ['Workflow Check', 'Live MySQL Result'],
                'rows' => [
                    ['Applicant & Dept', "{$employee->full_name} ({$employee->employee_code} · {$employee->department->name})"],
                    ['Leave Type & Date', "{$a['leave_label']} · {$leaveDate->format('D, d M Y')}"],
                    ['Reason', $reason],
                    ['Balance Check', "{$a['balance_before']} day(s) remaining (".($a['sufficient_balance'] ? 'Sufficient' : 'Insufficient').')'],
                    ['Attendance Anomaly Check', $a['anomaly_summary']],
                    ['Shift Coverage Check', $a['coverage_summary']],
                    ['AI Recommendation', $a['ai_recommendation']],
                    ['Formal Email Dispatch', $emailStatusLabel],
                    ['HR Dashboard Notification', 'Popped live unread alert for HR Admin & Manager'],
                ],
            ],
            'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)', 'POL-ATT-02 (Attendance & Lateness Protocol)'],
            'action_request_id' => null,
            'leave_request_id' => $lr->id,
            'email_log_id' => $email->id,
        ];
    }

    private function extractLeaveReason(string $prompt): string
    {
        if (preg_match('/(?:due to|because of|because|for|reason[:\s]*|sebab|kerana)\s+(.+)$/i', trim($prompt), $m)) {
            $cleaned = trim($m[1], " \t\n\r\0\x0B.,!?");
            if ($cleaned !== '' && ! preg_match('/^(annual|medical|sick)\s+leave$/i', $cleaned)) {
                return ucfirst($cleaned);
            }
        }

        return 'Personal / Family matters (submitted via ALORA Chatbot)';
    }

    private function isLeaveAndReschedulePrompt(string $normalized): bool
    {
        $hasLeave = $this->matchesAny($normalized, [
            'annual leave', 'medical leave', 'take leave', 'taking leave',
            'on leave', 'apply leave', 'cuti', 'sick leave', 'will take an annual',
            'will take a medical', 'will take leave', 'takes leave', 'took leave',
        ]) || preg_match('/\bmc\b/', $normalized) === 1;

        if (! $hasLeave) {
            return false;
        }

        // Ignore generic policy questions that don't mention rescheduling or a specific employee
        $hasReschedule = $this->matchesAny($normalized, [
            'redo', 'reschedule', 'rescheduled', 'scheduling', 'schedule',
            'shift', 'roster', 'cover', 'replace', 'jadual',
        ]);

        if ($hasReschedule) {
            return true;
        }

        // Pure pre-SQL routing: route to leave handler if reschedule keyword or explicit date is present
        return $this->resolveTargetDateFromPrompt($normalized) !== null;
    }

    private function detectLeaveType(string $normalized): string
    {
        if ($this->matchesAny($normalized, ['medical', 'sick', 'cuti sakit']) || preg_match('/\bmc\b/', $normalized) === 1) {
            return 'medical';
        }

        return 'annual';
    }

    private function resolveEmployeeFromPrompt(string $normalized): ?Employee
    {
        $employees = Employee::with('department')->orderBy('employee_code')->get();

        // Pass 1: exact full name or employee code
        foreach ($employees as $emp) {
            if (str_contains($normalized, strtolower($emp->full_name))
                || str_contains($normalized, strtolower($emp->employee_code))) {
                return $emp;
            }
        }

        // Pass 2: multi-word name chunk or distinctive token (skip generic Malay honorifics/patronymics)
        $ignoreTokens = ['bin', 'binti', 'encik', 'puan', 'en', 'pn', 'dr', 'a/l', 'a/p'];

        foreach ($employees as $emp) {
            $parts = array_values(array_filter(
                preg_split('/\s+/', strtolower($emp->full_name)) ?: [],
                fn (string $p) => strlen($p) >= 3 && ! in_array($p, $ignoreTokens, true)
            ));

            // Check any consecutive 2-word phrase first (e.g. "tan wei", "wei ming")
            for ($i = 0; $i < count($parts) - 1; $i++) {
                $pair = $parts[$i].' '.$parts[$i + 1];
                if (str_contains($normalized, $pair)) {
                    return $emp;
                }
            }
        }

        foreach ($employees as $emp) {
            $parts = array_values(array_filter(
                preg_split('/\s+/', strtolower($emp->full_name)) ?: [],
                fn (string $p) => strlen($p) >= 4 && ! in_array($p, $ignoreTokens, true)
            ));

            foreach ($parts as $token) {
                if (preg_match('/\b'.preg_quote($token, '/').'\b/', $normalized) === 1) {
                    return $emp;
                }
            }
        }

        return null;
    }

    private function resolveTargetDateFromPrompt(string $normalized): ?Carbon
    {
        // Map Bahasa Melayu month names to English for Carbon parsing
        $cleaned = str_replace(
            ['januari', 'februari', 'mac', 'mei', 'jun', 'julai', 'ogos', 'oktober', 'disember'],
            ['january', 'february', 'march', 'may', 'june', 'july', 'august', 'october', 'december'],
            $normalized
        );

        $currentYear = Carbon::now()->year;
        $monthsPattern = 'january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|jun|jul|aug|sep|sept|oct|nov|dec';

        // 1. ISO YYYY-MM-DD
        if (preg_match('/\b(20\d{2})-(\d{1,2})-(\d{1,2})\b/', $cleaned, $m)) {
            try {
                return Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
            } catch (\Throwable) {
            }
        }

        // 2. DD Month [YYYY] (e.g. "18 december", "18th dec 2026")
        if (preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+)?('.$monthsPattern.')(?:\s+(20\d{2}))?\b/', $cleaned, $m)) {
            $year = ! empty($m[3]) ? (int) $m[3] : $currentYear;
            try {
                return Carbon::parse("{$m[1]} {$m[2]} {$year}")->startOfDay();
            } catch (\Throwable) {
            }
        }

        // 3. Month DD [YYYY] (e.g. "december 18", "dec 18th 2026")
        if (preg_match('/\b('.$monthsPattern.')\s+(\d{1,2})(?:st|nd|rd|th)?(?:,?\s+(20\d{2}))?\b/', $cleaned, $m)) {
            $year = ! empty($m[3]) ? (int) $m[3] : $currentYear;
            try {
                return Carbon::parse("{$m[2]} {$m[1]} {$year}")->startOfDay();
            } catch (\Throwable) {
            }
        }

        // 4. DD/MM/YYYY or DD-MM-YYYY
        if (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](20\d{2})\b/', $cleaned, $m)) {
            try {
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
            } catch (\Throwable) {
            }
        }

        // 5. Relative keywords
        if ($this->matchesAny($cleaned, ['tomorrow', 'esok'])) {
            return Carbon::tomorrow();
        }
        if ($this->matchesAny($cleaned, ['today', 'hari ini'])) {
            return Carbon::today();
        }

        return null;
    }

    private function resolveDepartment(string $normalized): ?Department
    {
        if (str_contains($normalized, 'engineering') || str_contains($normalized, 'eng')) {
            return Department::where('code', 'ENG')->first();
        }
        if (str_contains($normalized, 'human resource') || preg_match('/\bhr\b/', $normalized)) {
            return Department::where('code', 'HR')->first();
        }
        if (str_contains($normalized, 'operation') || str_contains($normalized, 'ops')) {
            return Department::where('code', 'OPS')->first();
        }

        return null;
    }

    /**
     * @param  list<string>  $keywords
     */
    private function matchesAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (str_contains($text, $kw)) {
                return true;
            }
        }

        return false;
    }
}
