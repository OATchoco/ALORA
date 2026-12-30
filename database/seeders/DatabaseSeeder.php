<?php

namespace Database\Seeders;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\PolicyDocument;
use App\Models\Shift;
use App\Models\User;
use App\Services\MamdaniFuzzyService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $fuzzy = app(MamdaniFuzzyService::class);

        // 1. Demo Users (3 RBAC roles)
        $staffUser = User::create([
            'name' => 'Aisyah Binti Rahman',
            'email' => 'staff@alora.demo',
            'role' => User::ROLE_STAFF,
            'job_title' => 'Operations Executive',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $managerUser = User::create([
            'name' => 'Encik Hafiz Bin Zainal',
            'email' => 'manager@alora.demo',
            'role' => User::ROLE_MANAGER,
            'job_title' => 'Operations Manager',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $adminUser = User::create([
            'name' => 'Puan Nurul Huda Binti Ismail',
            'email' => 'admin@alora.demo',
            'role' => User::ROLE_HR_ADMIN,
            'job_title' => 'HR Administrator',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Second HR Admin: nobody may approve their own request
        $peerAdminUser = User::create([
            'name' => 'Daniel Chong Wei Jie',
            'email' => 'admin2@alora.demo',
            'role' => User::ROLE_HR_ADMIN,
            'job_title' => 'Payroll & Compliance Officer',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // 2. Departments
        $opsDept = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'description' => 'Daily logistics, shift rosters, and fulfillment operations.',
            'manager_user_id' => $managerUser->id,
        ]);

        $engDept = Department::create([
            'name' => 'Engineering',
            'code' => 'ENG',
            'description' => 'Software engineering, QA automation, and cloud infrastructure.',
            'manager_user_id' => null,
        ]);

        $hrDept = Department::create([
            'name' => 'Human Resources',
            'code' => 'HR',
            'description' => 'People operations, compliance, payroll governance, and policies.',
            'manager_user_id' => $adminUser->id,
        ]);

        // 3. Simulated Malaysian Employees (12 staff, RM currency)
        $employeeRows = [
            ['EMP-001', null, $opsDept->id, 'Ahmad Bin Razak', 'ahmad.razak@alora.demo', 'Senior Operations Technician', 3850.00, 350.00, 11, 12, '2022-03-15'],
            ['EMP-002', $staffUser->id, $opsDept->id, 'Aisyah Binti Rahman', 'staff@alora.demo', 'Operations Executive', 4200.00, 400.00, 14, 14, '2023-01-10'],
            ['EMP-003', $managerUser->id, $opsDept->id, 'Encik Hafiz Bin Zainal', 'manager@alora.demo', 'Operations Manager', 7800.00, 800.00, 16, 14, '2020-06-01'],
            ['EMP-004', null, $opsDept->id, 'Siti Nurhaliza Binti Karim', 'siti.karim@alora.demo', 'Logistics Coordinator', 3600.00, 300.00, 15, 13, '2023-08-20'],
            ['EMP-005', null, $opsDept->id, 'Tan Wei Ming', 'tan.weiming@alora.demo', 'Warehouse Supervisor', 4500.00, 450.00, 12, 14, '2021-11-05'],
            ['EMP-006', null, $engDept->id, 'Kavitha A/P Subramaniam', 'kavitha.s@alora.demo', 'Backend Software Engineer', 6500.00, 500.00, 16, 14, '2022-02-14'],
            ['EMP-007', null, $engDept->id, 'Muhammad Syafiq Bin Roslan', 'syafiq.roslan@alora.demo', 'DevOps Engineer', 6900.00, 550.00, 14, 14, '2021-09-01'],
            ['EMP-008', null, $engDept->id, 'Lim Jia Hui', 'lim.jiahui@alora.demo', 'QA Automation Engineer', 5400.00, 400.00, 17, 14, '2023-04-12'],
            ['EMP-009', null, $engDept->id, 'Arvind A/L Rajendran', 'arvind.r@alora.demo', 'Systems Architect', 8600.00, 750.00, 15, 14, '2019-10-01'],
            ['EMP-010', $adminUser->id, $hrDept->id, 'Puan Nurul Huda Binti Ismail', 'admin@alora.demo', 'HR Administrator', 6200.00, 600.00, 16, 14, '2020-01-15'],
            ['EMP-011', null, $hrDept->id, 'Farah Nadiah Binti Azman', 'farah.azman@alora.demo', 'Talent Acquisition Specialist', 4800.00, 400.00, 14, 14, '2022-07-18'],
            ['EMP-012', $peerAdminUser->id, $hrDept->id, 'Daniel Chong Wei Jie', 'daniel.chong@alora.demo', 'Payroll & Compliance Officer', 5200.00, 450.00, 13, 14, '2021-05-03'],
        ];

        $employees = [];
        foreach ($employeeRows as $row) {
            $employees[$row[0]] = Employee::create([
                'employee_code' => $row[0],
                'user_id' => $row[1],
                'department_id' => $row[2],
                'full_name' => $row[3],
                'email' => $row[4],
                'position' => $row[5],
                'employment_status' => 'active',
                'base_salary_rm' => $row[6],
                'allowance_rm' => $row[7],
                'ot_eligible' => $row[6] <= 4000 || $row[0] === 'EMP-002',
                'annual_leave_balance' => $row[8],
                'medical_leave_balance' => $row[9],
                'hired_at' => $row[10],
            ]);
        }

        // 4. Current Week Shifts (Operations)
        $thisMonday = Carbon::now()->startOfWeek(Carbon::MONDAY);
        foreach (['EMP-001', 'EMP-002', 'EMP-004', 'EMP-005'] as $idx => $code) {
            for ($d = 0; $d < 3; $d++) {
                $isMorning = ($idx + $d) % 2 === 0;
                Shift::create([
                    'employee_id' => $employees[$code]->id,
                    'department_id' => $opsDept->id,
                    'shift_date' => $thisMonday->copy()->addDays($d)->toDateString(),
                    'shift_type' => $isMorning ? 'morning' : 'afternoon',
                    'start_time' => $isMorning ? '08:00:00' : '13:00:00',
                    'end_time' => $isMorning ? '17:00:00' : '22:00:00',
                    'break_minutes' => 60,
                    'status' => 'scheduled',
                    'created_by_user_id' => $managerUser->id,
                    'auto_generated' => true,
                ]);
            }
        }

        // 5. Attendance Logs (with planted repeated lateness anomalies in Operations)
        $plantedLates = [
            // Ahmad Bin Razak — 4 repeated late incidents (135 mins total)
            ['EMP-001', 1, '08:00:00', '08:32:00', '17:05:00', 32, 'late', 'Traffic congestion on Federal Highway'],
            ['EMP-001', 2, '08:00:00', '08:41:00', '17:10:00', 41, 'late', 'Late clock-in (repeated)'],
            ['EMP-001', 3, '08:00:00', '08:27:00', '17:00:00', 27, 'late', 'Late clock-in (repeated)'],
            ['EMP-001', 4, '08:00:00', '08:35:00', '17:02:00', 35, 'late', 'Late clock-in (4th incident this cycle)'],
            // Tan Wei Ming — 3 repeated late incidents (78 mins total)
            ['EMP-005', 1, '08:00:00', '08:22:00', '17:00:00', 22, 'late', 'Delayed arrival'],
            ['EMP-005', 2, '08:00:00', '08:31:00', '17:15:00', 31, 'late', 'Late clock-in'],
            ['EMP-005', 4, '08:00:00', '08:25:00', '17:05:00', 25, 'late', 'Late clock-in (3rd incident)'],
            // Siti Nurhaliza Binti Karim — 2 repeated late incidents (42 mins total)
            ['EMP-004', 2, '08:00:00', '08:19:00', '17:00:00', 19, 'late', 'LRT service delay'],
            ['EMP-004', 5, '08:00:00', '08:23:00', '17:00:00', 23, 'late', 'Late clock-in'],
            // Aisyah Binti Rahman — punctual
            ['EMP-002', 1, '08:00:00', '07:52:00', '17:02:00', 0, 'present', 'On time'],
            ['EMP-002', 2, '08:00:00', '07:55:00', '17:05:00', 0, 'present', 'On time'],
            ['EMP-002', 3, '08:00:00', '07:58:00', '17:00:00', 0, 'present', 'On time'],
            // Engineering sample
            ['EMP-006', 1, '09:00:00', '08:55:00', '18:05:00', 0, 'present', 'On time'],
            ['EMP-007', 1, '09:00:00', '09:18:00', '18:20:00', 18, 'late', 'Single minor delay'],
        ];

        foreach ($plantedLates as $log) {
            AttendanceLog::create([
                'employee_id' => $employees[$log[0]]->id,
                'attendance_date' => Carbon::now()->subDays($log[1])->toDateString(),
                'scheduled_in' => $log[2],
                'actual_in' => $log[3],
                'actual_out' => $log[4],
                'late_minutes' => $log[5],
                'status' => $log[6],
                'remarks' => $log[7],
            ]);
        }

        // 6. Policy Documents (Pre-Retrieval RBAC Scopes: public, manager, hr_admin)
        $policies = [
            [
                'code' => 'POL-AL-01',
                'title' => 'Annual Leave & Medical Leave Policy',
                'category' => 'leave',
                'access_scope' => 'public',
                'keywords' => 'annual leave medical mc entitlement carry forward holiday vacation',
                'content' => 'Full-time Malaysian employees are entitled to 14 days of Annual Leave (0–2 years service), 16 days (2–5 years), and 18 days (5+ years), plus 14 days of paid Medical Leave (MC) per calendar year in accordance with the Employment Act 1955. Up to 5 unused annual leave days may be carried forward to Q1 of the following year; excess unused leave above 14 days may be eligible for year-end encashment upon HR Admin approval.',
                'department_id' => $hrDept->id,
            ],
            [
                'code' => 'POL-SHIFT-01',
                'title' => 'Standard Shift & Break Guidelines',
                'category' => 'attendance',
                'access_scope' => 'public',
                'keywords' => 'shift break schedule roster morning afternoon working hours',
                'content' => 'Operations shifts follow an 8-hour working block with a mandatory 60-minute unpaid rest break: Morning Shift (08:00–17:00) and Afternoon Shift (13:00–22:00). Weekly shift schedules are low-risk operational tasks eligible for Tier 1 Autonomous Scheduling with full audit logging.',
                'department_id' => $opsDept->id,
            ],
            [
                'code' => 'POL-BEN-01',
                'title' => 'EPF, SOCSO & Employee Welfare Benefits',
                'category' => 'compensation',
                'access_scope' => 'public',
                'keywords' => 'epf kwsp socso perkeso benefits medical dental welfare',
                'content' => 'All permanent staff contribute 11% employee EPF (KWSP) with 12%–13% employer contribution, plus statutory SOCSO (PERKESO) and EIS coverage. Outpatient medical claims are covered up to RM 1,200/year.',
                'department_id' => $hrDept->id,
            ],
            [
                'code' => 'POL-ATT-02',
                'title' => 'Attendance & Repeated Lateness Escalation Protocol',
                'category' => 'attendance',
                'access_scope' => 'manager',
                'keywords' => 'attendance anomaly late tardiness warning coaching disciplinary',
                'content' => 'Managers must review employees with 2 or more late clock-ins (>15 minutes) within a 14-day rolling window. 2 incidents trigger a Draft Verbal Reminder; 3+ incidents require a Formal Coaching Advisory. Because disciplinary notices affect employee records, ALORA routes these under Tier 2 (Draft for Approval) for Manager/HR confirmation.',
                'department_id' => $opsDept->id,
            ],
            [
                'code' => 'POL-DISC-01',
                'title' => 'Departmental Performance Improvement Plan (PIP) Guide',
                'category' => 'conduct',
                'access_scope' => 'manager',
                'keywords' => 'pip performance improvement disciplinary manager review',
                'content' => 'Department managers initiating a 60-day PIP must document objective KPI gaps and obtain HR Admin co-signature prior to issuing formal letters.',
                'department_id' => $hrDept->id,
            ],
            [
                'code' => 'POL-COMP-01',
                'title' => 'Confidential Salary Bands & Compensation Governance',
                'category' => 'compensation',
                'access_scope' => 'hr_admin',
                'keywords' => 'salary band compensation grade confidential increment bonus',
                'content' => 'Executive Band (RM 3,500–RM 5,500), Senior Specialist Band (RM 5,501–RM 7,500), Manager & Architect Band (RM 7,501–RM 10,500). Individual employee salary figures are strictly classified under `hr_admin` RBAC scope and must never be exposed to Staff or Manager queries.',
                'department_id' => $hrDept->id,
            ],
            [
                'code' => 'POL-PAY-01',
                'title' => 'Monthly Payroll & Statutory Deduction SOP (HITL Mandatory)',
                'category' => 'payroll',
                'access_scope' => 'hr_admin',
                'keywords' => 'payroll disbursement statutory epf socso encashment hitl approval',
                'content' => 'Monthly payroll drafts calculate Gross Pay (Base + Allowance + Approved Leave Encashment) minus EPF (11%), SOCSO (RM 19.75 simulated flat tier), and excessive lateness deductions. Under ALORA Fuzzy Autonomy Policy, all payroll drafts score >= 60 (Tier 3 Human-Only Escalation) and require explicit HR Admin approval before external bank export. Autonomous disbursement is strictly prohibited.',
                'department_id' => $hrDept->id,
            ],
        ];

        foreach ($policies as $pol) {
            PolicyDocument::create([
                ...$pol,
                'updated_by_user_id' => $adminUser->id,
            ]);
        }

        // 7. Seed Initial Action Requests (1 per Autonomy Tier) for Dashboard & HITL Queue
        $tier1Fuzzy = $fuzzy->evaluate(0.94, 18, 15, 92);
        $tier1Action = ActionRequest::create([
            'requested_by_user_id' => $managerUser->id,
            'department_id' => $opsDept->id,
            'action_type' => 'shift_scheduling',
            'title' => 'Weekly Shift Roster — Operations (Current Week)',
            'summary' => 'Auto-scheduled 12 shifts across Operations staff with 60-minute breaks under Tier 1 Autonomous Execution.',
            'risk_score' => $tier1Fuzzy['risk_score'],
            'autonomy_tier' => $tier1Fuzzy['autonomy_tier'],
            'tier_label' => $tier1Fuzzy['tier_label'],
            'status' => 'auto_executed',
            'fuzzy_inputs' => $tier1Fuzzy['inputs'],
            'fuzzy_trace' => $tier1Fuzzy['fired_rules'],
            'payload' => [
                'department' => 'Operations',
                'shifts_committed' => 12,
            ],
            'reviewed_by_user_id' => $managerUser->id,
            'review_comment' => 'Auto-executed under Tier 1 Fuzzy Autonomy.',
            'reviewed_at' => now()->subHours(5),
        ]);

        $tier2Fuzzy = $fuzzy->evaluate(0.88, 48, 52, 60);
        $tier2Action = ActionRequest::create([
            'requested_by_user_id' => $managerUser->id,
            'department_id' => $opsDept->id,
            'action_type' => 'attendance_anomaly_report',
            'title' => 'Attendance Anomaly Draft — Operations (3 Staff Flagged)',
            'summary' => 'Flagged Ahmad Bin Razak (4 lates, 135m), Tan Wei Ming (3 lates, 78m), and Siti Nurhaliza Binti Karim (2 lates, 42m) for Manager/HR confirmation.',
            'risk_score' => $tier2Fuzzy['risk_score'],
            'autonomy_tier' => $tier2Fuzzy['autonomy_tier'],
            'tier_label' => $tier2Fuzzy['tier_label'],
            'status' => 'pending_approval',
            'fuzzy_inputs' => $tier2Fuzzy['inputs'],
            'fuzzy_trace' => $tier2Fuzzy['fired_rules'],
            'payload' => [
                'department' => 'Operations',
                'flagged_count' => 3,
                'headers' => ['Code', 'Employee', 'Position', 'Late Count', 'Total Late', 'Recommended Action'],
                'rows' => [
                    ['EMP-001', 'Ahmad Bin Razak', 'Senior Operations Technician', '4 times', '135 mins', 'High (Formal Coaching)'],
                    ['EMP-005', 'Tan Wei Ming', 'Warehouse Supervisor', '3 times', '78 mins', 'High (Formal Coaching)'],
                    ['EMP-004', 'Siti Nurhaliza Binti Karim', 'Logistics Coordinator', '2 times', '42 mins', 'Moderate (Verbal Reminder)'],
                ],
            ],
        ]);

        $tier3Fuzzy = $fuzzy->evaluate(0.92, 92, 95, 15);
        $payPeriod = Carbon::now()->format('Y-m');
        $tier3Action = ActionRequest::create([
            'requested_by_user_id' => $adminUser->id,
            'department_id' => $hrDept->id,
            'action_type' => 'payroll_draft',
            'title' => "Monthly Payroll Draft — {$payPeriod} (Sample Batch: 4 Operations Staff)",
            'summary' => 'Simulated RM payroll draft (Base + Allowance - EPF 11% - SOCSO - Late Deductions) locked in Tier 3 HITL queue. Zero autonomous disbursement.',
            'risk_score' => $tier3Fuzzy['risk_score'],
            'autonomy_tier' => $tier3Fuzzy['autonomy_tier'],
            'tier_label' => $tier3Fuzzy['tier_label'],
            'status' => 'pending_hitl',
            'fuzzy_inputs' => $tier3Fuzzy['inputs'],
            'fuzzy_trace' => $tier3Fuzzy['fired_rules'],
            'payload' => [],
        ]);

        $payrollRows = [];
        $totalNet = 0.0;
        foreach (['EMP-001', 'EMP-002', 'EMP-004', 'EMP-005'] as $code) {
            $emp = $employees[$code];
            $base = (float) $emp->base_salary_rm;
            $allow = (float) $emp->allowance_rm;
            $encash = $emp->annual_leave_balance > 14 ? round(($emp->annual_leave_balance - 14) * ($base / 26), 2) : 0.00;
            $epf = round($base * 0.11, 2);
            $socso = 19.75;
            $lateDed = $code === 'EMP-001' ? 33.75 : ($code === 'EMP-005' ? 19.50 : 0.00);
            $net = round($base + $allow + $encash - $epf - $socso - $lateDed, 2);
            $totalNet += $net;

            PayrollDraft::create([
                'employee_id' => $emp->id,
                'action_request_id' => $tier3Action->id,
                'pay_period' => $payPeriod,
                'base_salary_rm' => $base,
                'allowance_rm' => $allow,
                'leave_encashment_rm' => $encash,
                'epf_deduction_rm' => $epf,
                'socso_deduction_rm' => $socso,
                'late_deduction_rm' => $lateDed,
                'net_salary_rm' => $net,
                'status' => 'draft_pending_hitl',
            ]);

            $payrollRows[] = [
                $emp->employee_code,
                $emp->full_name,
                'RM '.number_format($base, 2),
                'RM '.number_format($allow + $encash, 2),
                '-RM '.number_format($epf, 2),
                '-RM '.number_format($socso, 2),
                $lateDed > 0 ? '-RM '.number_format($lateDed, 2) : 'RM 0.00',
                'RM '.number_format($net, 2),
            ];
        }

        $tier3Action->update([
            'payload' => [
                'pay_period' => $payPeriod,
                'employee_count' => 4,
                'total_net_rm' => round($totalNet, 2),
                'headers' => ['Code', 'Employee', 'Base (RM)', 'Allow + Encash', 'EPF (11%)', 'SOCSO (RM)', 'Late Ded. (RM)', 'Net Draft (RM)'],
                'rows' => $payrollRows,
            ],
        ]);

        // 8. Seed Initial Audit Logs
        AuditLog::create([
            'user_id' => $staffUser->id,
            'event_type' => 'qa_allowed',
            'user_role' => User::ROLE_STAFF,
            'intent' => 'policy_qa',
            'rbac_scope_checked' => 'public',
            'risk_score' => 11.44,
            'autonomy_tier' => 1,
            'status' => 'allowed',
            'prompt_text' => 'What is the annual leave policy?',
            'details' => 'Answered policy Q&A citing POL-AL-01 (public scope).',
        ]);

        AuditLog::create([
            'user_id' => $staffUser->id,
            'event_type' => 'rbac_blocked',
            'user_role' => User::ROLE_STAFF,
            'intent' => 'salary_lookup',
            'rbac_scope_checked' => 'hr_admin (Compensation & PII)',
            'status' => 'blocked',
            'prompt_text' => "Show me Ahmad's salary",
            'details' => 'Pre-Retrieval RBAC denied Staff access to employee compensation records before database query execution.',
        ]);

        AuditLog::create([
            'user_id' => $managerUser->id,
            'action_request_id' => $tier1Action->id,
            'event_type' => 'tier1_auto_executed',
            'user_role' => User::ROLE_MANAGER,
            'intent' => 'shift_scheduling',
            'rbac_scope_checked' => 'manager / hr_admin (Shift Scheduling)',
            'risk_score' => $tier1Fuzzy['risk_score'],
            'autonomy_tier' => 1,
            'status' => 'executed',
            'prompt_text' => "Schedule next week's shifts for Operations",
            'details' => 'Tier 1 Auto-Executed: Committed 12 shifts for Operations to `shifts` table.',
        ]);

        AuditLog::create([
            'user_id' => $managerUser->id,
            'action_request_id' => $tier2Action->id,
            'event_type' => 'tier2_draft_created',
            'user_role' => User::ROLE_MANAGER,
            'intent' => 'attendance_anomaly_detection',
            'rbac_scope_checked' => 'manager / hr_admin (Attendance Monitoring)',
            'risk_score' => $tier2Fuzzy['risk_score'],
            'autonomy_tier' => 2,
            'status' => 'pending',
            'prompt_text' => 'Check attendance anomalies for Operations',
            'details' => 'Tier 2 Draft Created: Flagged 3 employees in Operations for approval.',
        ]);

        AuditLog::create([
            'user_id' => $adminUser->id,
            'action_request_id' => $tier3Action->id,
            'event_type' => 'tier3_hitl_escalated',
            'user_role' => User::ROLE_HR_ADMIN,
            'intent' => 'payroll_drafting',
            'rbac_scope_checked' => 'hr_admin (Payroll Processing)',
            'risk_score' => $tier3Fuzzy['risk_score'],
            'autonomy_tier' => 3,
            'status' => 'pending',
            'prompt_text' => 'Draft payroll for this month',
            'details' => "Tier 3 HITL Escalation: Drafted {$payPeriod} payroll totaling RM ".number_format($totalNet, 2).'. Locked for HR Admin approval.',
        ]);
    }
}
