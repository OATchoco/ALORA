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
        private readonly MamdaniFuzzyService $fuzzy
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
                    ."]. Employee compensation records require `hr_admin` clearance. This request was blocked BEFORE querying MySQL and has been recorded in the audit log.",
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
            'message' => "Tier 1 Autonomous Execution Complete: Scheduled ".($employees->count() * 5)." weekday shifts for {$department->name} (week starting {$nextMonday->format('d M Y')}) and committed directly to MySQL `shifts` table. Sample Monday assignments:",
            'table' => [
                'headers' => ['Code', 'Employee', 'Start Date', 'Shift', 'Hours', 'Break'],
                'rows' => $createdRows,
            ],
            'citations' => ['POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'action_request_id' => $actionRequest->id,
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
                'message' => "Access Denied (Pre-Retrieval RBAC): Payroll drafting is strictly restricted to `hr_admin`. Your role ({$user->roleLabel()}) cannot access payroll calculation tools. Logged to audit trail.",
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
                    'RM '.number_format($epf + $socso + $lateDeduction, 2),
                    'RM '.number_format($net, 2),
                ];
            }

            $req->update([
                'payload' => [
                    'pay_period' => $payPeriod,
                    'employee_count' => $employees->count(),
                    'total_net_rm' => round($totalNet, 2),
                    'headers' => ['Code', 'Employee', 'Base (RM)', 'Allow + Encash', 'Deductions (EPF/SOCSO/Late)', 'Net Draft (RM)'],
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
            'message' => "Tier 3 Human-Only Escalation (Action #{$actionRequest->id}): Simulated payroll draft for {$payPeriod} (Total Net: RM ".number_format($totalNet, 2).") has been saved to `payroll_drafts` and LOCKED in the HR Admin HITL Queue. ALORA never executes live payment disbursement.",
            'table' => [
                'headers' => ['Code', 'Employee', 'Base (RM)', 'Allow + Encash', 'Deductions (EPF/SOCSO/Late)', 'Net Draft (RM)'],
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
