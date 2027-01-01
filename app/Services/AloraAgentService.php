<?php

namespace App\Services;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PolicyDocument;
use App\Models\Shift;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AloraAgentService
{
    /** POL-ATT-02: arrivals more than 15 minutes late, within a 14-day rolling window. */
    private const LATE_MINUTES_ALLOWED = 15;

    public const LATE_WINDOW_DAYS = 14;

    private const LATE_COUNT_FLAGGED = 2;

    private const MONTH_NAMES = '\b(january|february|march|april|may|june|july|august|september|october|november|december)\b';

    /** Action type of the Generate Shift Draft button. */
    private const COPY_WEEK = 'shift_draft_copy';

    public const ROSTER_HEADERS = ['Code', 'Employee', 'Date', 'Shift', 'Hours', 'Break'];

    private bool $isReadByGemini = false;

    /** Set while an approved draft is being carried out. */
    private ?ActionRequest $approvedDraft = null;

    public function __construct(
        private readonly ActionRiskService $risk,
        private readonly ActionRollbackService $rollback,
        private readonly ActionAlertService $alerts,
        private readonly DailyAttendanceSimulationService $attendanceSim,
        private readonly StaffRequestService $staffRequests,
        private readonly StaffRequestPromptParser $requestParser,
        private readonly GeminiService $gemini,
        private readonly PayrollService $payroll,
        private readonly ScheduleComplianceService $compliance,
        private readonly HrQuestionService $questions
    ) {}

    /**
     * Process a user prompt through Pre-Retrieval RBAC -> Intent Routing -> Mamdani Fuzzy Autonomy Control.
     *
     * @return array<string, mixed>
     */
    public function handlePrompt(User $user, string $prompt): array
    {
        // A common HR question goes straight to its policy, so it works with and without Gemini
        if ($topics = $this->questions->topics($user, $prompt)) {
            return [...$this->handlePolicyRagQuery($user, $prompt, strtolower($prompt), $topics), 'understood_by' => 'Built-in rules'];
        }

        // Gemini reads free wording. The rules below take over when it is not set up or does not answer.
        $fields = $this->gemini->understand($prompt);
        $this->isReadByGemini = $fields !== null;

        return [
            ...($fields ? $this->routeFields($user, $prompt, $fields) : $this->routeByRules($user, $prompt)),
            'understood_by' => $fields ? 'Gemini' : 'Built-in rules',
        ];
    }

    /**
     * Gemini only names the intent. Each handler still checks the role and calculates the risk itself.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function routeFields(User $user, string $prompt, array $fields): array
    {
        // The handlers look names, departments and dates up in the text, so add what Gemini worked out
        $normalized = strtolower(trim(implode(' ', [
            $prompt,
            $fields['person'],
            $fields['department'],
            $fields['start_date']?->format('j F Y'),
            $fields['leave_category'] === 'sick' ? 'medical' : '',
        ])));

        return match ($fields['intent']) {
            'leave', 'shift_swap', 'overtime_claim' => $this->handleStaffRequest($user, $prompt, $this->requestParser->fromFields($user, $prompt, $fields)),
            'salary_lookup' => $this->handleSalaryQuery($user, $prompt, $normalized),
            'payroll_draft' => $this->handlePayrollDraftAction($user, $prompt),
            'cancel_employee_leave' => $this->handleCancelLeaveAndRescheduleAction($user, $prompt, $normalized),
            'record_employee_leave' => $this->handleLeaveAndRescheduleAction($user, $prompt, $normalized),
            'schedule_shifts' => $this->handleShiftSchedulingAction($user, $prompt, $normalized),
            'attendance_anomalies' => $this->handleAttendanceAnomalyAction($user, $prompt, $normalized),
            'policy_question' => $this->handlePolicyRagQuery(
                $user,
                $prompt,
                strtolower($prompt.' '.implode(' ', $fields['search_terms'])),
                $this->questions->topics($user, $prompt, implode(' ', $fields['search_terms']))
            ),
            default => $this->plainReply('other', implode(', ', $user->allowedPolicyScopes()), 'I can help with leave, shift swaps, overtime claims and HR policy questions'.($user->isHrAdmin() ? ', and with rosters, attendance checks and payroll drafts' : '').'. What would you like to do?'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function routeByRules(User $user, string $prompt): array
    {
        $normalized = strtolower(trim($prompt));

        // The user's own leave, swap or overtime comes first: "cuti tanpa gaji" is not a salary question.
        $parsedRequest = $this->requestParser->parse($user, $prompt);

        if ($parsedRequest) {
            return $this->handleStaffRequest($user, $prompt, $parsedRequest);
        }

        if ($this->matchesAny($normalized, ['salary', 'gaji', 'compensation', 'pay slip', 'payslip', 'how much does', 'earn'])) {
            return $this->handleSalaryQuery($user, $prompt, $normalized);
        }

        if ($this->matchesAny($normalized, ['payroll', 'draft payroll', 'run payroll', 'monthly pay', 'encashment'])) {
            return $this->handlePayrollDraftAction($user, $prompt);
        }

        if ($this->isCancelLeaveAndReschedulePrompt($normalized)) {
            return $this->handleCancelLeaveAndRescheduleAction($user, $prompt, $normalized);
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
                    .']. Employee compensation records require hr_admin clearance. This request was blocked BEFORE querying MySQL and has been recorded in the audit log.',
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

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'qa_allowed',
            'user_role' => $user->role,
            'intent' => 'salary_lookup',
            'rbac_scope_checked' => $scopeChecked,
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
            'fuzzy' => null,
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
        $scopeChecked = 'hr_admin (Shift Scheduling)';

        if (! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'shift_scheduling',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Only HR Admin can auto-generate departmental shift rosters.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'shift_scheduling',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Scheduling departmental shifts requires the HR Admin role.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $this->attendanceSim->syncIfDue();

        $department = $this->departmentFor($normalized);

        if (! $department) {
            return $this->plainReply('shift_scheduling', $scopeChecked, 'Which department is this for: '.Department::orderBy('name')->pluck('name')->join(', ', ' or ').'?');
        }

        $employees = Employee::where('department_id', $department->id)->orderBy('employee_code')->get();

        $nextMonday = Carbon::parse($this->approvedDraft?->payload['draft']['from'] ?? Carbon::now()->next(Carbon::MONDAY)->toDateString());
        $createdRows = [];
        $shiftCount = 0;

        $outcome = $this->carryOut($user, $prompt, $normalized, 'shift_scheduling', $scopeChecked, $department, $nextMonday, $nextMonday->copy()->addDays(4), null, function () use ($user, $department, $employees, $nextMonday, &$createdRows, &$shiftCount): array {
            for ($day = 0; $day < 5; $day++) {
                $date = $nextMonday->copy()->addDays($day);
                $dayShifts = $this->assignDayShifts($department, $date->toDateString(), $user, $day);
                $shiftCount += $dayShifts->count();

                if ($day === 0) {
                    $createdRows = $dayShifts->map(fn (Shift $shift) => [
                        $shift->employee->employee_code,
                        $shift->employee->full_name,
                        $date->format('D, d M Y'),
                        ucfirst($shift->shift_type),
                        substr($shift->start_time, 0, 5).' - '.substr($shift->end_time, 0, 5),
                        $shift->break_minutes.' min',
                    ])->all();
                }
            }

            return [
                'title' => "Weekly Shift Roster — {$department->name} (Week of {$nextMonday->format('d M Y')})",
                'summary' => "{$shiftCount} weekday shifts across {$employees->count()} {$department->name} staff with 60-minute statutory breaks.",
                'headers' => ['Code', 'Employee', 'Start Date', 'Shift', 'Hours', 'Break'],
                'rows' => $createdRows,
                'payload' => [
                    'department' => $department->name,
                    'week_start' => $nextMonday->toDateString(),
                    'shifts_committed' => $shiftCount,
                ],
            ];
        }, fn (int $added, int $changed) => [
            'confidence' => $this->risk->confidence(
                $prompt,
                'roster',
                [
                    'week' => preg_match('/\bnext week|\b(minggu|pekan) (depan|hadapan)/', $normalized) === 1,
                ],
                1,
                $this->isReadByGemini,
                // Only next week's roster can be generated
                preg_match('/\bthis week\b|\bminggu ini\b/', $normalized) === 1
            ),
            'impact' => $this->risk->rosterImpact($added, $changed),
            'category' => 'roster',
        ]);

        return [
            ...$this->outcomeReply($outcome, $scopeChecked, "Scheduled {$shiftCount} weekday shifts for {$department->name} (week starting {$nextMonday->format('d M Y')}). Sample Monday assignments:"),
            'citations' => ['POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'roster_week' => $nextMonday->toDateString(),
            'roster_label' => "Open Next Week's Roster Board",
        ];
    }

    /**
     * What copying the previous week would add, without saving anything.
     *
     * @return array{rows: list<list<string>>, violations: list<string>}
     */
    public function previewWeekCopy(User $user, Department $department, Carbon $from): array
    {
        DB::beginTransaction();

        try {
            $shifts = $this->saveWeekCopy($user, $department, $from);

            return [
                'rows' => $shifts->map(fn (Shift $shift) => $this->rosterRow($shift))->all(),
                'violations' => $shifts->unique('employee_id')->flatMap(fn (Shift $shift) => $this->compliance->violations($shift->employee, $shift->shift_date))->values()->all(),
            ];
        } finally {
            DB::rollBack();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function copyPreviousWeek(User $user, Department $department, Carbon $from): array
    {
        $scopeChecked = 'hr_admin (Shift Scheduling)';
        $week = $from->format('d M Y');

        if ($this->previewWeekCopy($user, $department, $from)['rows'] === []) {
            return $this->plainReply('shift_scheduling', $scopeChecked, "There is nothing to copy into the week of {$week} for {$department->name}.");
        }

        $count = 0;
        $outcome = $this->carryOut($user, 'Generate Shift Draft button', '', self::COPY_WEEK, $scopeChecked, $department, $from, $from->copy()->addDays(6), null, function () use ($user, $department, $from, $week, &$count): array {
            $shifts = $this->saveWeekCopy($user, $department, $from);
            $count = $shifts->count();

            return [
                'title' => "Shift Draft — {$department->name} (Week of {$week})",
                'summary' => "{$count} shifts copied from the previous week for {$department->name}.",
                'headers' => self::ROSTER_HEADERS,
                'rows' => $shifts->map(fn (Shift $shift) => $this->rosterRow($shift))->all(),
                'payload' => ['department' => $department->name, 'week_start' => $from->toDateString(), 'shifts_committed' => $count],
            ];
        }, fn (int $added, int $changed) => [
            'confidence' => ActionRiskService::FORM_CONFIDENCE,
            'impact' => $this->risk->rosterImpact($added, $changed),
            'category' => 'roster',
        ]);

        return $this->outcomeReply($outcome, $scopeChecked, "Copied {$count} shifts for {$department->name} into the week of {$week}.");
    }

    /**
     * Repeat last week's shifts for everybody who is still active, not on leave and not rostered yet on that day.
     *
     * @return Collection<int, Shift>
     */
    private function saveWeekCopy(User $user, Department $department, Carbon $from): Collection
    {
        $key = fn (int $employeeId, Carbon $date): string => $employeeId.'|'.$date->toDateString();
        $to = $from->copy()->addDays(6)->toDateString();

        $taken = Shift::whereDate('shift_date', '>=', $from->toDateString())->whereDate('shift_date', '<=', $to)->get()
            ->concat(AttendanceLog::where('status', 'on_leave')->whereDate('attendance_date', '>=', $from->toDateString())->whereDate('attendance_date', '<=', $to)->get())
            ->map(fn (Shift|AttendanceLog $record) => $key($record->employee_id, $record->shift_date ?? $record->attendance_date))
            ->flip();

        return Shift::with('employee')
            ->where('department_id', $department->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('shift_date', '>=', $from->copy()->subWeek()->toDateString())
            ->whereDate('shift_date', '<', $from->toDateString())
            ->whereHas('employee', fn ($q) => $q->withoutTrashed()->where('department_id', $department->id)->where('employment_status', '!=', 'inactive'))
            ->orderBy('shift_date')
            ->orderBy('employee_id')
            ->get()
            ->reject(fn (Shift $shift) => $taken->has($key($shift->employee_id, $shift->shift_date->copy()->addWeek())))
            ->map(function (Shift $shift) use ($user): Shift {
                $copy = $shift->replicate()->fill([
                    'shift_date' => $shift->shift_date->copy()->addWeek()->toDateString(),
                    'status' => 'scheduled',
                    'created_by_user_id' => $user->id,
                    'auto_generated' => true,
                ]);
                $copy->save();

                return $copy;
            })
            ->values();
    }

    /**
     * @return list<string>
     */
    private function rosterRow(Shift $shift): array
    {
        return [
            $shift->employee->employee_code,
            $shift->employee->full_name,
            $shift->shift_date->format('D, d M Y'),
            $shift->is_rest_day ? 'Rest day' : ucfirst($shift->shift_type),
            $shift->is_rest_day ? '—' : substr($shift->start_time, 0, 5).' - '.substr($shift->end_time, 0, 5),
            $shift->break_minutes.' min',
        ];
    }

    /**
     * Try a roster change, score what it really changes, then keep it or turn it into a draft for approval.
     *
     * @param  \Closure(): array<string, mixed>  $apply  makes the change and describes it
     * @param  \Closure(int, int): array<string, mixed>  $inputs  fuzzy inputs from the shifts added and changed
     * @return array{action: ActionRequest, fuzzy: array<string, mixed>, is_done: bool}|array{violations: list<string>}
     */
    private function carryOut(User $user, string $prompt, string $normalized, string $intent, string $scopeChecked, Department $department, Carbon $from, Carbon $to, ?Employee $employee, \Closure $apply, \Closure $inputs): array
    {
        $outcome = DB::transaction(function () use ($user, $prompt, $normalized, $intent, $scopeChecked, $department, $from, $to, $employee, $apply, $inputs): array {
            // One roster action at a time for each department, so the snapshot stays correct
            Department::whereKey($department->id)->lockForUpdate()->first();
            $draft = $this->approvedDraft;

            if ($draft && ! ActionRequest::whereKey($draft->id)->whereIn('status', ActionRequest::PENDING_STATUSES)->lockForUpdate()->exists()) {
                throw new \DomainException('This action request has already been processed.');
            }

            $before = $this->rollback->capture($department, $from, $to, $employee);
            DB::beginTransaction();

            try {
                $result = $apply();
                $changes = $this->rollback->changes($before, $this->rollback->capture($department, $from, $to, $employee));

                if ($violations = $this->brokenLimits($changes['shifts'])) {
                    DB::rollBack();

                    return ['violations' => $violations];
                }

                $added = count(array_filter($changes['shifts'], fn (array $change) => $change['before'] === null));
                $fuzzy = $this->risk->assess(...[
                    ...$inputs($added, count($changes['shifts']) - $added),
                    'reversibility' => $this->risk->rosterReversibility($from),
                ]);
                $isDone = $draft !== null || $fuzzy['autonomy_tier'] === 1;
                $isDone ? DB::commit() : DB::rollBack();
            } catch (\Throwable $e) {
                DB::rollBack();

                throw $e;
            }

            $snapshot = ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'changes' => $changes];

            if ($draft) {
                $draft->update(['status' => 'approved', 'snapshot' => $snapshot, 'payload' => [...$draft->payload, ...$result['payload'], 'rows' => $result['rows']]]);

                return ['action' => $draft, 'fuzzy' => $fuzzy, 'is_done' => true];
            }

            $isEscalated = $fuzzy['autonomy_tier'] === 3;
            $action = ActionRequest::create([
                'requested_by_user_id' => $user->id,
                'department_id' => $department->id,
                'action_type' => $intent,
                'title' => $result['title'],
                'summary' => ($isDone ? 'Executed automatically: ' : 'Not carried out yet: ').$result['summary'],
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'tier_label' => $fuzzy['tier_label'],
                'status' => $isDone ? 'auto_executed' : ($isEscalated ? 'pending_hitl' : 'pending_approval'),
                'fuzzy_inputs' => $fuzzy['inputs'],
                'fuzzy_trace' => $fuzzy['fired_rules'],
                'payload' => [
                    ...$result['payload'],
                    'headers' => $result['headers'],
                    'rows' => $result['rows'],
                    'basis' => $fuzzy['basis'],
                    // Fixed now, because "next week" means another week by the time of approval
                    'draft' => $isDone ? null : ['prompt' => $prompt, 'normalized' => $normalized, 'from' => $from->toDateString(), 'employee_id' => $employee?->id],
                ],
                'snapshot' => $isDone ? $snapshot : null,
                'reviewed_by_user_id' => $isDone ? $user->id : null,
                'reviewed_at' => $isDone ? now() : null,
                'review_comment' => $isDone ? 'Auto-executed under Tier 1 Fuzzy Autonomy.' : null,
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $action->id,
                'event_type' => $isDone ? 'tier1_auto_executed' : ($isEscalated ? 'tier3_hitl_escalated' : 'tier2_draft_created'),
                'user_role' => $user->role,
                'intent' => $intent,
                'rbac_scope_checked' => $scopeChecked,
                'risk_score' => $fuzzy['risk_score'],
                'autonomy_tier' => $fuzzy['autonomy_tier'],
                'status' => $isDone ? 'executed' : 'pending',
                'prompt_text' => $prompt,
                'details' => ($isDone ? 'Tier 1 Auto-Executed: ' : "Tier {$fuzzy['autonomy_tier']} draft, nothing changed yet: ").$result['summary'],
                'metadata' => $result['payload'],
            ]);

            return ['action' => $action, 'fuzzy' => $fuzzy, 'is_done' => $isDone];
        });

        if (isset($outcome['violations'])) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'policy_blocked',
                'user_role' => $user->role,
                'intent' => $intent,
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Hard policy gate, nothing changed: '.implode(' ', $outcome['violations']),
            ]);
        } elseif (! $outcome['is_done']) {
            $this->alerts->waitingForReview($outcome['action']);
        }

        return $outcome;
    }

    /**
     * Employment Act limits that the changed shifts would break. They are checked before any score counts.
     *
     * @param  list<array{id: int, before: array<string, mixed>|null, after: array<string, mixed>|null}>  $changes
     * @return list<string>
     */
    private function brokenLimits(array $changes): array
    {
        return collect($changes)
            ->pluck('after')
            ->filter(fn (?array $shift) => $shift !== null && $shift['status'] !== 'cancelled' && ! $shift['is_rest_day'])
            ->unique(fn (array $shift) => $shift['employee_id'].'|'.Carbon::parse($shift['shift_date'])->startOfWeek(Carbon::MONDAY)->toDateString())
            ->flatMap(fn (array $shift) => $this->compliance->violations(Employee::findOrFail($shift['employee_id']), Carbon::parse($shift['shift_date'])))
            ->values()
            ->all();
    }

    /**
     * @param  array{action: ActionRequest, fuzzy: array<string, mixed>, is_done: bool}|array{violations: list<string>}  $outcome
     * @return array<string, mixed>
     */
    private function outcomeReply(array $outcome, string $scopeChecked, string $doneMessage): array
    {
        if (isset($outcome['violations'])) {
            return [
                ...$this->plainReply('roster_change', $scopeChecked, "Blocked by the Employment Act 1955 limits, so nothing was changed or saved as a draft.\n".implode("\n", $outcome['violations'])),
                'status' => 'policy_blocked',
            ];
        }

        ['action' => $action, 'fuzzy' => $fuzzy, 'is_done' => $isDone] = $outcome;
        $tier = $fuzzy['autonomy_tier'];

        return [
            'status' => $isDone ? 'tier1_auto_executed' : ($tier === 3 ? 'tier3_hitl_escalated' : 'tier2_draft_created'),
            'intent' => $action->action_type,
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => $isDone
                ? "Tier 1 Autonomous Execution Complete: {$doneMessage}"
                : 'Nothing has changed yet. This needs '.($tier === 3 ? 'an HR Admin' : 'approval')." first (Action #{$action->id}, risk {$fuzzy['risk_score']}/100).\nIntent: {$fuzzy['basis']['intent_confidence']}.\nImpact: {$fuzzy['basis']['impact_magnitude']}.\nThis is what will change after approval:",
            'table' => ['headers' => $action->payload['headers'], 'rows' => $action->payload['rows']],
            'action_request_id' => $action->id,
        ];
    }

    /**
     * Carry out a draft that a reviewer has just approved. The role and team checks run again for the reviewer.
     *
     * @throws \DomainException when it can no longer be carried out
     */
    public function executeDraft(ActionRequest $action, User $reviewer): void
    {
        $draft = $action->payload['draft'];

        if ($draft['from'] < today()->toDateString()) {
            throw new \DomainException('The date of this draft has passed. Reject it and ask again.');
        }

        $this->approvedDraft = $action;

        try {
            $reply = match ($action->action_type) {
                self::COPY_WEEK => $this->copyPreviousWeek($reviewer, $action->department, Carbon::parse($draft['from'])),
                'shift_scheduling' => $this->handleShiftSchedulingAction($reviewer, $draft['prompt'], $draft['normalized']),
                'leave_and_reschedule' => $this->handleLeaveAndRescheduleAction($reviewer, $draft['prompt'], $draft['normalized']),
                'leave_cancel_and_reschedule' => $this->handleCancelLeaveAndRescheduleAction($reviewer, $draft['prompt'], $draft['normalized']),
            };
        } finally {
            $this->approvedDraft = null;
        }

        if ($action->fresh()->status !== 'approved') {
            throw new \DomainException($reply['message']);
        }
    }

    /**
     * The employee and date of the draft being approved, or what the message says.
     *
     * @return array{Employee|null, Carbon|null}
     */
    private function employeeAndDate(string $normalized): array
    {
        if ($draft = $this->approvedDraft?->payload['draft']) {
            return [Employee::with('department')->find($draft['employee_id']), Carbon::parse($draft['from'])];
        }

        return [$this->requestParser->findEmployee($normalized), $this->requestParser->dates($normalized)[0] ?? null];
    }

    /**
     * @return array{value: float, basis: string}
     */
    private function leaveConfidence(string $prompt, string $normalized, Employee $employee): array
    {
        $dates = array_unique(array_map(fn (Carbon $date) => $date->toDateString(), $this->requestParser->dates($normalized)));

        // Only one day can be handled at a time, so a second date makes the message unclear
        return $this->risk->confidence($prompt, 'roster', ['date' => $this->requestParser->hasExactDate($prompt)], $this->requestParser->countNamedEmployees($normalized), $this->isReadByGemini, count($dates) > 1, $this->requestParser->isFullName($prompt, $employee));
    }

    /**
     * Tier 1 Autonomous Execution: Record employee leave for a specific date and rebalance department shifts that day.
     */
    private function handleLeaveAndRescheduleAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'hr_admin (Leave & Shift Reschedule)';

        if (! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Only HR Admin can record leave deductions or reschedule departmental shifts.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Recording employee leave and rescheduling departmental shifts requires HR Admin clearance. This request was blocked before querying or updating MySQL.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        [$employee, $targetDate] = $this->employeeAndDate($normalized);

        if (! $employee || ! $targetDate) {
            return [
                'status' => 'allowed',
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => null,
                'message' => 'I could not identify both the employee and the exact date to reschedule. Please specify both, for example: "On '.today()->addWeek()->format('j F Y').' Tan Wei Ming will take an annual leave, redo the scheduling for that day".',
                'table' => null,
                'citations' => ['POL-SHIFT-01 (Standard Shift & Break Guidelines)', 'POL-AL-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        if ($blocked = $this->blockOwnLeave($user, $employee, $prompt, 'leave_and_reschedule', $scopeChecked)) {
            return $blocked;
        }

        $leaveType = $this->detectLeaveType($normalized);
        $balanceCol = $leaveType === 'medical' ? 'medical_leave_balance' : 'annual_leave_balance';
        $leaveLabel = $leaveType === 'medical' ? 'Medical Leave' : 'Annual Leave';
        $dateStr = $targetDate->toDateString();

        $existingLog = AttendanceLog::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        $alreadyOnLeave = $existingLog && $existingLog->status === 'on_leave';

        if (! $alreadyOnLeave && $existingLog?->actual_in) {
            return $this->plainReply('leave_and_reschedule', $scopeChecked, "{$employee->full_name} already has a clock-in record on {$targetDate->format('D, d M Y')}, so leave cannot be recorded for that day.");
        }

        if (! $alreadyOnLeave && (int) $employee->{$balanceCol} < 1) {
            return [
                'status' => 'allowed',
                'intent' => 'leave_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => null,
                'message' => "Cannot record {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}: remaining {$leaveLabel} balance is 0 days.",
                'table' => null,
                'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $department = $employee->department;
        $balanceBefore = (int) $employee->{$balanceCol};
        $balanceAfter = $alreadyOnLeave ? $balanceBefore : max(0, $balanceBefore - 1);
        $scheduleRows = [];
        $rebalancedCount = 0;

        $outcome = $this->carryOut($user, $prompt, $normalized, 'leave_and_reschedule', $scopeChecked, $department, $targetDate, $targetDate, $employee, function () use ($user, $employee, $department, $targetDate, $dateStr, $leaveType, $leaveLabel, $balanceCol, $alreadyOnLeave, $existingLog, $balanceBefore, $balanceAfter, &$scheduleRows, &$rebalancedCount): array {
            if (! $alreadyOnLeave) {
                $employee->update([$balanceCol => $balanceAfter]);
            }

            // Capture previous shift (if any) and remove employee's shift for that day
            $removedShift = Shift::where('employee_id', $employee->id)
                ->whereDate('shift_date', $dateStr)
                ->first();

            $scheduledIn = $removedShift?->start_time ?? '08:00:00';

            // An existing leave record keeps its remark, which may point to the approved request
            if (! $alreadyOnLeave) {
                ($existingLog ?? new AttendanceLog(['employee_id' => $employee->id, 'attendance_date' => $dateStr]))->fill([
                    'scheduled_in' => $scheduledIn,
                    'actual_in' => null,
                    'actual_out' => null,
                    'late_minutes' => 0,
                    'status' => 'on_leave',
                    'remarks' => "{$leaveLabel} — rescheduled via ALORA",
                ])->save();
            }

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

            foreach ($this->assignDayShifts($department, $dateStr, $user) as $shift) {
                $rebalancedCount++;
                $scheduleRows[] = [
                    $shift->employee->employee_code,
                    $shift->employee->full_name,
                    ucfirst($shift->shift_type).' Shift',
                    substr($shift->start_time, 0, 5).'–'.substr($shift->end_time, 0, 5),
                    $shift->netHours().'h',
                    $shift->auto_generated ? 'Rebalanced coverage' : 'Kept as set',
                ];
            }

            return [
                'title' => "{$leaveLabel} & Shift Rebalance — {$employee->full_name} ({$targetDate->format('d M Y')})",
                'summary' => "{$leaveLabel} for {$employee->full_name} on {$targetDate->format('D, d M Y')} (balance {$balanceBefore}→{$balanceAfter} days), their shift removed, and {$rebalancedCount} {$department->name} staff rebalanced.",
                'headers' => ['Code', 'Employee', 'Assignment', 'Hours', 'Leave / Net', 'Action Taken'],
                'rows' => $scheduleRows,
                'payload' => [
                    'employee_code' => $employee->employee_code,
                    'employee_name' => $employee->full_name,
                    'department' => $department->name,
                    'target_date' => $dateStr,
                    'leave_type' => $leaveType,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'rebalanced_staff_count' => $rebalancedCount,
                ],
            ];
        }, fn (int $added, int $changed) => [
            'confidence' => $this->leaveConfidence($prompt, $normalized, $employee),
            'impact' => $this->risk->rosterImpact($added, $changed, ...$this->teamAway($department, $dateStr)),
            'category' => $leaveType === 'medical' ? 'medical_leave' : 'annual_leave',
        ]);

        $deductionNote = $alreadyOnLeave
            ? "{$employee->full_name} was already marked on leave for {$targetDate->format('D, d M Y')}, so leave balance stayed at {$balanceAfter} days (no double deduction)."
            : "{$leaveLabel} balance updated from {$balanceBefore} → {$balanceAfter} days.";

        return [
            ...$this->outcomeReply($outcome, $scopeChecked, "Recorded {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}, removed their shift, and rebalanced {$rebalancedCount} remaining {$department->name} staff across Morning & Afternoon coverage.\n{$deductionNote}"),
            'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)', 'POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'roster_week' => $targetDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'roster_label' => 'Open '.$targetDate->format('d M').' Roster Board',
        ];
    }

    /**
     * Tier 1 Autonomous Execution: Cancel an employee's leave on a specific date, refund leave balance (+1), and reschedule shifts.
     */
    private function handleCancelLeaveAndRescheduleAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'hr_admin (Leave Cancel & Reschedule)';

        if (! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Only HR Admin can cancel leave balances or reschedule departmental shifts.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Cancelling leave records and rescheduling departmental shifts requires HR Admin clearance. To cancel your own pending request, open Requests and choose Cancel.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        [$employee, $targetDate] = $this->employeeAndDate($normalized);

        if (! $employee || ! $targetDate) {
            return [
                'status' => 'allowed',
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => null,
                'message' => 'Please specify both the employee and the date to cancel leave for, e.g.: "Cancel the leave for Tan Wei Ming on '.today()->addWeek()->format('j F Y').' and reschedule the shift".',
                'table' => null,
                'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        if ($blocked = $this->blockOwnLeave($user, $employee, $prompt, 'leave_cancel_and_reschedule', $scopeChecked)) {
            return $blocked;
        }

        $dateStr = $targetDate->toDateString();
        $existingLeave = AttendanceLog::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->where('status', 'on_leave')
            ->first();

        if (! $existingLeave) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'qa_allowed',
                'user_role' => $user->role,
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'allowed',
                'prompt_text' => $prompt,
                'details' => "No active on_leave record found for {$employee->full_name} on {$dateStr}; balance unchanged.",
            ]);

            return [
                'status' => 'allowed',
                'intent' => 'leave_cancel_and_reschedule',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => true,
                'fuzzy' => null,
                'message' => "No active leave record was found for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}. Their Annual Leave balance remains unchanged at {$employee->annual_leave_balance} days (no duplicate refund applied).",
                'table' => null,
                'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)'],
                'action_request_id' => null,
            ];
        }

        $remarksLower = strtolower((string) $existingLeave->remarks);
        $leaveType = match (true) {
            str_contains($remarksLower, 'unpaid') => 'unpaid',
            str_contains($remarksLower, 'medical') => 'medical',
            default => 'annual',
        };
        $balanceCol = $leaveType === 'medical' ? 'medical_leave_balance' : 'annual_leave_balance';
        $leaveLabel = ucfirst($leaveType).' Leave';
        $refundDays = $leaveType === 'unpaid' ? 0 : 1;

        $department = $employee->department;
        $balanceBefore = (int) $employee->{$balanceCol};
        $balanceAfter = $balanceBefore + $refundDays;
        $scheduleRows = [];
        $rescheduledCount = 0;

        $outcome = $this->carryOut($user, $prompt, $normalized, 'leave_cancel_and_reschedule', $scopeChecked, $department, $targetDate, $targetDate, $employee, function () use ($user, $employee, $department, $existingLeave, $targetDate, $dateStr, $leaveType, $leaveLabel, $balanceCol, $balanceBefore, $balanceAfter, &$scheduleRows, &$rescheduledCount): array {
            // 1. Add the leave day back (unpaid leave never used one)
            $employee->update([$balanceCol => $balanceAfter]);

            // 2. Remove the on_leave attendance record for that date
            $existingLeave->delete();
            $this->closeFullyCancelledRequest((string) $existingLeave->remarks);

            // 3. Rebalance the team, now including the returned employee
            foreach ($this->assignDayShifts($department, $dateStr, $user) as $shift) {
                $rescheduledCount++;
                $isReturned = $shift->employee_id === $employee->id;

                $scheduleRows[] = [
                    $shift->employee->employee_code,
                    $shift->employee->full_name,
                    ucfirst($shift->shift_type).' Shift',
                    substr($shift->start_time, 0, 5).'–'.substr($shift->end_time, 0, 5),
                    $isReturned ? "{$balanceBefore} → {$balanceAfter} days" : $shift->netHours().'h',
                    $isReturned ? 'Leave cancelled & restored to roster' : 'Rebalanced coverage',
                ];
            }

            return [
                'title' => "Cancel {$leaveLabel} & Reschedule — {$employee->full_name} ({$targetDate->format('d M Y')})",
                'summary' => "{$leaveLabel} for {$employee->full_name} on {$targetDate->format('D, d M Y')} cancelled (balance {$balanceBefore}→{$balanceAfter} days), and {$rescheduledCount} {$department->name} staff rescheduled.",
                'headers' => ['Code', 'Employee', 'Assignment', 'Hours', 'Leave / Net', 'Action Taken'],
                'rows' => $scheduleRows,
                'payload' => [
                    'employee_code' => $employee->employee_code,
                    'employee_name' => $employee->full_name,
                    'department' => $department->name,
                    'target_date' => $dateStr,
                    'leave_type' => $leaveType,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'rescheduled_staff_count' => $rescheduledCount,
                ],
            ];
        }, fn (int $added, int $changed) => [
            'confidence' => $this->leaveConfidence($prompt, $normalized, $employee),
            'impact' => $this->risk->rosterImpact($added, $changed),
            'category' => $leaveType === 'medical' ? 'medical_leave' : 'annual_leave',
        ]);

        return [
            ...$this->outcomeReply($outcome, $scopeChecked, "Cancelled {$leaveLabel} for {$employee->full_name} ({$employee->employee_code}) on {$targetDate->format('D, d M Y')}, ".($refundDays ? "added 1 day back to the balance ({$balanceBefore} → {$balanceAfter} days)" : 'left the balance unchanged (unpaid leave)').", and rescheduled {$rescheduledCount} {$department->name} staff for full shift coverage."),
            'citations' => ['POL-AL-01 (Annual & Medical Leave Policy)', 'POL-SHIFT-01 (Standard Shift & Break Guidelines)'],
            'roster_week' => $targetDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'roster_label' => 'Open '.$targetDate->format('d M').' Roster Board',
        ];
    }

    /**
     * Tier 2 Draft for Approval: Attendance Anomaly Detection.
     */
    private function handleAttendanceAnomalyAction(User $user, string $prompt, string $normalized): array
    {
        $scopeChecked = 'hr_admin (Attendance Monitoring)';

        if (! $user->isHrAdmin()) {
            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'rbac_blocked',
                'user_role' => $user->role,
                'intent' => 'attendance_anomaly_detection',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'blocked',
                'prompt_text' => $prompt,
                'details' => 'Only HR Admin can inspect departmental attendance anomaly reports.',
            ]);

            return [
                'status' => 'rbac_blocked',
                'intent' => 'attendance_anomaly_detection',
                'rbac_scope_checked' => $scopeChecked,
                'rbac_allowed' => false,
                'fuzzy' => null,
                'message' => 'Access Denied (Pre-Retrieval RBAC): Departmental attendance anomaly reports are restricted to the HR Admin role.',
                'table' => null,
                'citations' => [],
                'action_request_id' => null,
            ];
        }

        $this->attendanceSim->syncIfDue();

        $department = $this->departmentFor($normalized);

        if (! $department) {
            return $this->plainReply('attendance_anomaly_detection', $scopeChecked, 'Which department is this for: '.Department::orderBy('name')->pluck('name')->join(', ', ' or ').'?');
        }

        return $this->checkAttendance(
            $user,
            $department,
            today()->subDays(self::LATE_WINDOW_DAYS - 1),
            today(),
            $this->risk->confidence($prompt, 'attendance', ['department' => true], 1, $this->isReadByGemini),
            $prompt
        );
    }

    /**
     * Flag repeated lateness, missed clock-outs and absences, and stage them as one report for HR Admin.
     *
     * @param  array{value: float, basis: string}  $confidence
     * @return array<string, mixed>
     */
    public function checkAttendance(User $user, Department $department, Carbon $from, Carbon $to, array $confidence = ActionRiskService::FORM_CONFIDENCE, string $prompt = 'Check Attendance Anomaly button'): array
    {
        $scopeChecked = 'hr_admin (Attendance Monitoring)';
        $period = "{$from->format('d M Y')} to {$to->format('d M Y')}";

        $flagged = AttendanceLog::query()
            ->selectRaw("employee_id,
                SUM(CASE WHEN status = 'late' AND late_minutes > ? THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN status = 'late' AND late_minutes > ? THEN late_minutes ELSE 0 END) as total_late_minutes,
                SUM(CASE WHEN actual_in IS NOT NULL AND actual_out IS NULL AND attendance_date < ? THEN 1 ELSE 0 END) as missed_clock_outs,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absences", [self::LATE_MINUTES_ALLOWED, self::LATE_MINUTES_ALLOWED, today()->toDateString()])
            ->whereDate('attendance_date', '>=', $from->toDateString())
            ->whereDate('attendance_date', '<=', $to->toDateString())
            ->whereHas('employee', fn ($q) => $q->where('department_id', $department->id))
            ->groupBy('employee_id')
            ->with('employee')
            ->get()
            ->filter(fn (AttendanceLog $row) => $row->late_count >= self::LATE_COUNT_FLAGGED || $row->missed_clock_outs > 0 || $row->absences > 0)
            ->values();

        if ($flagged->isEmpty()) {
            return $this->plainReply('attendance_anomaly_detection', $scopeChecked, "No anomalies in {$department->name} from {$period}: no repeated lateness over ".self::LATE_MINUTES_ALLOWED.' minutes, missed clock-out or absence, so there is nothing to approve.');
        }

        // POL-ATT-02 always asks a person first. A high score makes it an escalation.
        $fuzzy = $this->risk->assess(
            $confidence,
            $this->risk->attendanceImpact(
                $flagged->count(),
                Employee::where('department_id', $department->id)->count(),
                (int) $flagged->max(fn (AttendanceLog $row) => $row->late_count + $row->missed_clock_outs + $row->absences)
            ),
            'attendance'
        );
        $tier = $fuzzy['autonomy_tier'];
        $headers = ['Code', 'Employee', 'Position', 'Late Count', 'Total Late', 'Missed Clock-Outs', 'Absences', 'Recommended Action'];

        $rows = $flagged->map(fn (AttendanceLog $row): array => [
            $row->employee->employee_code,
            $row->employee->full_name,
            $row->employee->position,
            $row->late_count.' times',
            $row->total_late_minutes.' mins',
            (string) $row->missed_clock_outs,
            (string) $row->absences,
            match (true) {
                $row->late_count >= 3 => 'High (Formal Coaching)',
                $row->late_count >= self::LATE_COUNT_FLAGGED => 'Moderate (Verbal Reminder)',
                default => 'Check the record with the employee',
            },
        ])->all();

        $actionRequest = ActionRequest::create([
            'requested_by_user_id' => $user->id,
            'department_id' => $department->id,
            'action_type' => 'attendance_anomaly_report',
            'title' => "Attendance Anomaly Draft — {$department->name} ({$flagged->count()} Staff Flagged)",
            'summary' => "{$flagged->count()} employee(s) in {$department->name} with repeated lateness (".self::LATE_COUNT_FLAGGED.' or more arrivals over '.self::LATE_MINUTES_ALLOWED." minutes late), a missed clock-out or an absence from {$period}. No coaching email is sent before HR Admin approves.",
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $tier,
            'tier_label' => $fuzzy['tier_label'],
            'status' => $tier === 3 ? 'pending_hitl' : 'pending_approval',
            'fuzzy_inputs' => $fuzzy['inputs'],
            'fuzzy_trace' => $fuzzy['fired_rules'],
            'payload' => [
                'department' => $department->name,
                'period' => $period,
                'flagged_count' => $flagged->count(),
                'headers' => $headers,
                'rows' => $rows,
                'basis' => $fuzzy['basis'],
            ],
        ]);
        $this->alerts->waitingForReview($actionRequest);

        AuditLog::create([
            'user_id' => $user->id,
            'action_request_id' => $actionRequest->id,
            'event_type' => $tier === 3 ? 'tier3_hitl_escalated' : 'tier2_draft_created',
            'user_role' => $user->role,
            'intent' => 'attendance_anomaly_detection',
            'rbac_scope_checked' => $scopeChecked,
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $tier,
            'status' => 'pending',
            'prompt_text' => $prompt,
            'details' => "Tier {$tier} Draft Created (Action #{$actionRequest->id}): Flagged {$flagged->count()} employee(s) in {$department->name} for approval.",
            'metadata' => ['flagged_count' => $flagged->count(), 'period' => $period],
        ]);

        return [
            'status' => $tier === 3 ? 'tier3_hitl_escalated' : 'tier2_draft_created',
            'intent' => 'attendance_anomaly_detection',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Tier {$tier} Draft for Approval (Action #{$actionRequest->id}): {$flagged->count()} employee(s) flagged in {$department->name} from {$period}. No warning emails were sent. Please review the draft on the dashboard.",
            'table' => ['headers' => $headers, 'rows' => $rows],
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

        $month = $this->payrollMonth($prompt);

        return $this->draftPayroll(
            $user,
            $month,
            $this->risk->confidence($prompt, 'payroll', ['month' => preg_match('/\bmonth(ly)?\b|\bbulan\b|'.self::MONTH_NAMES.'/i', $prompt) === 1], 1, $this->isReadByGemini),
            $prompt
        );
    }

    /**
     * @param  array{value: float, basis: string}  $confidence
     * @return array<string, mixed>
     */
    public function draftPayroll(User $user, Carbon $month, array $confidence = ActionRiskService::FORM_CONFIDENCE, string $prompt = 'Generate Payroll Draft button'): array
    {
        $scopeChecked = 'hr_admin (Payroll Processing)';

        if ($existing = $this->payroll->existingBatch($month)) {
            return $this->existingPayrollReply($existing, $month, $scopeChecked);
        }

        try {
            $batch = $this->payroll->createBatch($user, $month, $confidence);
        } catch (UniqueConstraintViolationException) {
            // Another HR Admin drafted the same month at the same moment
            return $this->existingPayrollReply($this->payroll->existingBatch($month), $month, $scopeChecked);
        } catch (\DomainException $e) {
            return $this->plainReply('payroll_drafting', $scopeChecked, $e->getMessage());
        }

        $this->alerts->waitingForReview($batch);
        $fuzzy = $batch->payload['fuzzy'];
        $tier = $fuzzy['autonomy_tier'];
        $status = $tier === 3 ? 'tier3_hitl_escalated' : 'tier2_draft_created';
        $payPeriod = $batch->payload['pay_period'];
        $totalNet = number_format($batch->payload['total_net_rm'], 2);

        AuditLog::create([
            'user_id' => $user->id,
            'action_request_id' => $batch->id,
            'event_type' => $status,
            'user_role' => $user->role,
            'intent' => 'payroll_drafting',
            'rbac_scope_checked' => $scopeChecked,
            'risk_score' => $fuzzy['risk_score'],
            'autonomy_tier' => $fuzzy['autonomy_tier'],
            'status' => 'pending',
            'prompt_text' => $prompt,
            'details' => "Tier {$tier} Draft (Action #{$batch->id}): Drafted {$payPeriod} payroll totaling RM {$totalNet}. Locked for HR Admin approval.",
            'metadata' => ['pay_period' => $payPeriod, 'total_net_rm' => $batch->payload['total_net_rm']],
        ]);

        return [
            'status' => $status,
            'intent' => 'payroll_drafting',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => $fuzzy,
            'message' => "Payroll draft for {$payPeriod} is ready (Action #{$batch->id}, total net RM {$totalNet}). It includes approved overtime, EPF, SOCSO and EIS, and waits for an HR Admin to approve it. ALORA never makes the payment.",
            'table' => [
                'headers' => PayrollService::HEADERS,
                'rows' => array_slice($batch->payload['rows'], 0, 8),
            ],
            'citations' => ['POL-PAY-01 (Monthly Payroll & Statutory Deduction SOP)'],
            'action_request_id' => $batch->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function existingPayrollReply(?ActionRequest $batch, Carbon $month, string $scopeChecked): array
    {
        $isApproved = $batch?->status === 'approved';

        return [
            ...$this->plainReply('payroll_drafting', $scopeChecked, "Payroll for {$month->format('F Y')} already exists".($batch ? " (Action #{$batch->id})" : '').'. '.($isApproved
                ? 'It is approved, so it cannot be drafted again.'
                : 'Approve it, or reject it first if the figures must be calculated again.')),
            'action_request_id' => $batch?->trashed() ? null : $batch?->id,
        ];
    }

    /**
     * This month, unless the message names another one. A month without a year is the latest one that has started.
     */
    private function payrollMonth(string $prompt): Carbon
    {
        $month = today()->startOfMonth();

        if (preg_match('/\b(last|previous) month\b|\bbulan (lepas|lalu)\b/i', $prompt)) {
            return $month->subMonth();
        }

        if (preg_match('/'.self::MONTH_NAMES.'(?:\s+(\d{4}))?/i', $prompt, $match)) {
            $named = Carbon::parse("1 {$match[1]} ".($match[2] ?? $month->year));

            return ! isset($match[2]) && $named->isAfter($month) ? $named->subYear() : $named;
        }

        return $month;
    }

    /**
     * Pre-Retrieval RBAC-Filtered RAG Policy Q&A.
     * Filters `policy_documents.access_scope` INSIDE the MySQL WHERE clause BEFORE ranking results.
     *
     * @param  list<string>  $topics  Policy codes of a common question, which come before the keyword search
     */
    private function handlePolicyRagQuery(User $user, string $prompt, string $normalized, array $topics = []): array
    {
        $allowedScopes = $user->allowedPolicyScopes();
        $scopeChecked = implode(', ', $allowedScopes);

        // Pre-retrieval MySQL filtering by access_scope
        $candidates = PolicyDocument::whereIn('access_scope', $allowedScopes)->get();

        $terms = array_values(array_filter(
            preg_split('/[^a-z0-9]+/', $normalized) ?: [],
            fn (string $w) => strlen($w) >= 3 && ! in_array($w, ['what', 'the', 'for', 'how', 'show', 'about', 'can', 'does', 'this', 'that', 'with', 'berapa', 'hari', 'saya', 'yang', 'untuk', 'boleh', 'macam', 'mana', 'bila', 'apa', 'kena', 'nak', 'policy', 'polisi'], true)
        ));

        $known = $candidates->whereIn('code', $topics)->sortBy(fn (PolicyDocument $doc) => array_search($doc->code, $topics, true));

        $scored = $known->isNotEmpty()
            ? $known->map(fn (PolicyDocument $doc): array => ['doc' => $doc, 'score' => 1000])->values()
            : $candidates->map(fn (PolicyDocument $doc): array => ['doc' => $doc, 'score' => $this->policyScore($doc, $terms)])->sortByDesc('score')->values();

        $top = $scored->first();
        $restrictedHit = $known->isNotEmpty() ? null : PolicyDocument::whereNotIn('access_scope', $allowedScopes)
            ->get(['code', 'title', 'keywords', 'access_scope'])
            ->first(fn (PolicyDocument $doc) => $this->policyScore($doc, $terms) > ($top['score'] ?? 0));

        // The question is about a restricted policy when that policy matches better than any the user may read
        if ($restrictedHit || ! $top || $top['score'] === 0) {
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

            AuditLog::create([
                'user_id' => $user->id,
                'event_type' => 'qa_allowed',
                'user_role' => $user->role,
                'intent' => 'policy_qa',
                'rbac_scope_checked' => $scopeChecked,
                'status' => 'allowed',
                'prompt_text' => $prompt,
                'details' => 'No permitted policy answered this question.',
            ]);

            return $this->plainReply('policy_qa', $scopeChecked, $this->questions->isMalay($prompt)
                ? 'Saya tidak jumpa polisi tentang perkara itu. Cuba tanya dengan ayat lain, atau hubungi HR Admin.'
                : 'I could not find a policy about that. Try other words, or ask HR Admin.');
        }

        $topDoc = $top['doc'];

        // HR Admin policies, such as salary bands, are quoted as they are and never sent to Gemini
        $sources = $scored->where('score', '>', 0)->pluck('doc')->where('access_scope', '!=', 'hr_admin')->take(3)->values();
        $ownRecords = $this->questions->ownRecords($user, $topics, $prompt);
        $written = $topDoc->access_scope !== 'hr_admin' && $sources->isNotEmpty() ? $this->gemini->answerFromPolicies($prompt, $sources, $ownRecords !== '') : null;

        // A common question always has its policy, so an answer that used none of them is replaced by the policy text
        if ($known->isNotEmpty() && $written && $written['codes'] === []) {
            $written = null;
        }

        $cited = $written ? $sources->whereIn('code', $written['codes']) : collect([$topDoc]);

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'qa_allowed',
            'user_role' => $user->role,
            'intent' => 'policy_qa',
            'rbac_scope_checked' => $scopeChecked,
            'status' => 'allowed',
            'prompt_text' => $prompt,
            'details' => $cited->isEmpty() ? 'No permitted policy answered this question.' : 'Answered policy Q&A citing '.$cited->pluck('code')->join(', ').($written ? ' (written by Gemini).' : '.'),
            'metadata' => ['policy_codes' => $cited->pluck('code')->all(), 'written_by_gemini' => (bool) $written],
        ]);

        return [
            'status' => 'allowed',
            'intent' => 'policy_qa',
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => null,
            'message' => trim(($written['answer'] ?? "{$topDoc->title} [{$topDoc->code} — Scope: {$topDoc->access_scope}]\n\n".$this->questions->inLanguageOf($prompt, $topDoc->content))
                ."\n\n".$ownRecords),
            'table' => null,
            'citations' => $cited->map(fn (PolicyDocument $doc) => "{$doc->code}: {$doc->title} (Scope: {$doc->access_scope})")->values()->all(),
            'action_request_id' => null,
        ];
    }

    /**
     * @param  list<string>  $terms
     */
    private function policyScore(PolicyDocument $policy, array $terms): int
    {
        $heading = strtolower($policy->title.' '.$policy->keywords);
        $body = strtolower($policy->category.' '.$policy->content);

        return collect($terms)->unique()->sum(fn (string $term) => str_contains($heading, $term) ? 3 : (str_contains($body, $term) ? 1 : 0));
    }

    private function isCancelLeaveAndReschedulePrompt(string $normalized): bool
    {
        $hasCancel = $this->matchesAny($normalized, ['cancel', 'revert', 'revoke', 'undo', 'remove', 'batal', 'batalkan']);
        $hasLeave = $this->matchesAny($normalized, ['leave', 'cuti', 'mc', 'annual', 'medical']);

        return $hasCancel && $hasLeave;
    }

    /**
     * Submit the user's own leave, shift swap or overtime. The rules are the same as for the request form.
     *
     * @param  array{data: array<string, mixed>, missing: string|null}  $parsed
     * @return array<string, mixed>
     */
    private function handleStaffRequest(User $user, string $prompt, array $parsed): array
    {
        $scopeChecked = 'self_service (own request)';
        $intent = $parsed['data']['request_type'];

        if ($parsed['missing']) {
            return $this->plainReply($intent, $scopeChecked, $parsed['missing']);
        }

        try {
            $staffRequest = $this->staffRequests->submit($user, $parsed['data'], 'ai_chat', $prompt);
        } catch (ValidationException $e) {
            return $this->plainReply($intent, $scopeChecked, 'This request was not submitted. '.implode(' ', $e->validator->errors()->all()));
        }

        return [
            ...$this->plainReply($intent, $scopeChecked, "{$staffRequest->typeLabel()} {$staffRequest->reference()} submitted. Status: {$staffRequest->statusLabel()}."),
            'status' => 'request_submitted',
            'table' => [
                'headers' => ['Check', 'Result'],
                'rows' => [
                    ['Date', $staffRequest->periodLabel()],
                    ['Reason', $staffRequest->reason],
                    ...array_map(fn (array $check) => [$check['label'], $check['value']], $staffRequest->checks ?? []),
                ],
            ],
            'staff_request_id' => $staffRequest->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function plainReply(string $intent, string $scopeChecked, string $message): array
    {
        return [
            'status' => 'allowed',
            'intent' => $intent,
            'rbac_scope_checked' => $scopeChecked,
            'rbac_allowed' => true,
            'fuzzy' => null,
            'message' => $message,
            'table' => null,
            'citations' => [],
            'action_request_id' => null,
        ];
    }

    /**
     * Nobody records or cancels their own leave directly.
     *
     * @return array<string, mixed>|null
     */
    private function blockOwnLeave(User $user, Employee $employee, string $prompt, string $intent, string $scopeChecked): ?array
    {
        if ($employee->user_id !== $user->id) {
            return null;
        }

        $message = 'You cannot record or cancel your own leave directly. Please submit a request so that another approver can decide.';

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'rbac_blocked',
            'user_role' => $user->role,
            'intent' => $intent,
            'rbac_scope_checked' => $scopeChecked,
            'status' => 'blocked',
            'prompt_text' => $prompt,
            'details' => $message,
        ]);

        return [...$this->plainReply($intent, $scopeChecked, $message), 'status' => 'rbac_blocked', 'rbac_allowed' => false];
    }

    /**
     * @return array{int, int} staff on leave that day, and the size of the team
     */
    private function teamAway(Department $department, string $date): array
    {
        $team = Employee::where('department_id', $department->id)->where('employment_status', '!=', 'inactive')->pluck('id');
        $away = AttendanceLog::whereIn('employee_id', $team)->whereDate('attendance_date', $date)->where('status', 'on_leave')->count();

        return [$away, $team->count()];
    }

    /**
     * Alternate morning and afternoon for everyone in the department who is not on leave that day.
     * Manual shifts, swapped shifts and rest days stay as they are.
     *
     * @return Collection<int, Shift>
     */
    private function assignDayShifts(Department $department, string $date, User $user, int $offset = 0): Collection
    {
        $onLeaveIds = AttendanceLog::whereDate('attendance_date', $date)->where('status', 'on_leave')->pluck('employee_id');
        $existing = Shift::where('department_id', $department->id)->whereDate('shift_date', $date)->get()->keyBy('employee_id');
        $team = Employee::where('department_id', $department->id)
            ->where('employment_status', '!=', 'inactive')
            ->whereNotIn('id', $onLeaveIds)
            ->orderBy('employee_code')
            ->get();

        return $team->values()->map(function (Employee $employee, int $index) use ($department, $date, $user, $offset, $existing): Shift {
            $shift = $existing->get($employee->id) ?? new Shift(['employee_id' => $employee->id, 'shift_date' => $date]);
            $keep = $shift->exists
                && $shift->status !== 'cancelled'
                && (! $shift->auto_generated || $shift->is_rest_day || $shift->status !== 'scheduled');

            if (! $keep) {
                $isMorning = ($index + $offset) % 2 === 0;
                $shift->fill([
                    'department_id' => $department->id,
                    'shift_type' => $isMorning ? 'morning' : 'afternoon',
                    'start_time' => $isMorning ? '08:00:00' : '13:00:00',
                    'end_time' => $isMorning ? '17:00:00' : '22:00:00',
                    'break_minutes' => 60,
                    'is_rest_day' => false,
                    'status' => 'scheduled',
                    'created_by_user_id' => $user->id,
                    'auto_generated' => true,
                ])->save();
            }

            return $shift->setRelation('employee', $employee);
        })->reject(fn (Shift $shift) => $shift->is_rest_day)->values();
    }

    /**
     * Leave approved through a request keeps its reference in the attendance remark.
     * Once every day of it has been cancelled, the request itself is cancelled too.
     */
    private function closeFullyCancelledRequest(string $remarks): void
    {
        if (! preg_match('/#SR-(\d+)\)/', $remarks, $match)
            || AttendanceLog::where('status', 'on_leave')->where('remarks', $remarks)->exists()) {
            return;
        }

        StaffRequest::whereKey((int) $match[1])
            ->where('status', StaffRequest::APPROVED)
            ->update(['status' => StaffRequest::CANCELLED]);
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
        return $this->requestParser->dates($normalized) !== [];
    }

    private function detectLeaveType(string $normalized): string
    {
        if ($this->matchesAny($normalized, ['medical', 'sick', 'cuti sakit']) || preg_match('/\bmc\b/', $normalized) === 1) {
            return 'medical';
        }

        return 'annual';
    }

    /**
     * The department of the draft being approved, or the one in the message. Without one, ALORA asks.
     */
    private function departmentFor(string $normalized): ?Department
    {
        return $this->approvedDraft?->department ?? $this->resolveDepartment($normalized);
    }

    private function resolveDepartment(string $normalized): ?Department
    {
        if (preg_match('/\b(eng|engineering|kejuruteraan)\b/', $normalized)) {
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
