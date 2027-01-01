<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\Shift;
use App\Models\User;
use App\Services\DailyAttendanceSimulationService;
use App\Services\MamdaniFuzzyService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AloraPrototypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));
        $this->seed(DatabaseSeeder::class);
    }

    public function test_demo_login_and_role_middleware_enforcement(): void
    {
        // Staff can log in via demo button and access /chat, but is blocked from /audit-logs (403)
        $this->post(route('demo.login'), ['role' => 'staff'])
            ->assertRedirect(route('chat.index'));

        $this->get(route('chat.index'))->assertOk();
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Earned Salary')
            ->assertDontSee('Monthly Payroll Draft')
            ->assertDontSee('Ahmad Bin Razak');
        $this->get(route('fuzzy.index'))->assertForbidden();
        $this->get(route('audit.index'))->assertForbidden();

        // Manager sees neither the simulator, the audit log nor the governance queue
        $manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $this->actingAs($manager)->get(route('fuzzy.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Team Dashboard')
            ->assertDontSee('Attendance Anomaly Draft')
            ->assertDontSee('Monthly Payroll Draft');

        // HR Admin can access /fuzzy-simulator, /audit-logs, and full /dashboard including Payroll Draft
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $this->actingAs($admin)->get(route('fuzzy.index'))->assertOk();
        $this->actingAs($admin)->get(route('audit.index'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Monthly Payroll Draft');
    }

    public function test_mamdani_fuzzy_service_tiers_and_simulator_endpoint(): void
    {
        $fuzzy = app(MamdaniFuzzyService::class);

        $tier1 = $fuzzy->evaluate(0.94, 18, 15, 92);
        $this->assertSame(1, $tier1['autonomy_tier']);
        $this->assertLessThan(30, $tier1['risk_score']);
        $this->assertNotEmpty($tier1['fired_rules']);

        $tier2 = $fuzzy->evaluate(0.88, 48, 52, 60);
        $this->assertSame(2, $tier2['autonomy_tier']);
        $this->assertGreaterThanOrEqual(30, $tier2['risk_score']);
        $this->assertLessThan(60, $tier2['risk_score']);

        $tier3 = $fuzzy->evaluate(0.92, 92, 95, 15);
        $this->assertSame(3, $tier3['autonomy_tier']);
        $this->assertGreaterThanOrEqual(60, $tier3['risk_score']);

        // Nothing outside the input ranges may run by itself
        $this->assertSame([3, 100.0], [$fuzzy->evaluate(NAN, 18, 15, 92)['autonomy_tier'], (float) $fuzzy->evaluate(0.94, 180, 15, 92)['risk_score']]);

        // The band edges belong to the lower tier, and a policy floor never lowers a tier
        $this->assertSame(1, $fuzzy->withMinimumTier($tier1, 1)['autonomy_tier']);
        $this->assertSame(2, $fuzzy->withMinimumTier($tier1, 2)['autonomy_tier']);
        $this->assertSame(3, $fuzzy->withMinimumTier($tier3, 2)['autonomy_tier']);

        // Fuzzy Simulator endpoint is restricted to HR Admin only
        $staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $this->actingAs($staff)
            ->postJson(route('fuzzy.evaluate'), [
                'intent_confidence' => 0.92,
                'impact_magnitude' => 92,
                'data_sensitivity' => 95,
                'action_reversibility' => 15,
            ])
            ->assertForbidden();

        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $this->actingAs($admin)
            ->postJson(route('fuzzy.evaluate'), [
                'intent_confidence' => 0.92,
                'impact_magnitude' => 92,
                'data_sensitivity' => 95,
                'action_reversibility' => 15,
            ])
            ->assertOk()
            ->assertJsonPath('autonomy_tier', 3);
    }

    public function test_pre_retrieval_rbac_blocks_staff_salary_query_and_allows_public_policy(): void
    {
        $staff = User::where('email', 'staff@alora.demo')->firstOrFail();

        // Public annual leave policy allowed
        $this->actingAs($staff)
            ->postJson(route('chat.send'), ['prompt' => 'What is the annual leave policy?'])
            ->assertOk()
            ->assertJsonPath('response.status', 'allowed')
            ->assertJsonPath('response.rbac_allowed', true);

        // Salary query blocked pre-retrieval for staff & logged
        $beforeBlocked = AuditLog::where('event_type', 'rbac_blocked')->count();

        $this->actingAs($staff)
            ->postJson(route('chat.send'), ['prompt' => "Show me Ahmad's salary"])
            ->assertOk()
            ->assertJsonPath('response.status', 'rbac_blocked')
            ->assertJsonPath('response.rbac_allowed', false);

        $this->assertSame($beforeBlocked + 1, AuditLog::where('event_type', 'rbac_blocked')->count());

        // HR Admin is allowed to view Ahmad's salary
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $this->actingAs($admin)
            ->postJson(route('chat.send'), ['prompt' => "Show me Ahmad's salary"])
            ->assertOk()
            ->assertJsonPath('response.status', 'allowed')
            ->assertJsonPath('response.rbac_allowed', true);
    }

    public function test_tier1_shift_scheduling_and_tier2_attendance_anomaly_and_payroll_approval(): void
    {
        $manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();

        // Operations belong to HR Admin
        foreach (["Schedule next week's shifts for Operations", 'Check attendance anomalies for Operations', 'Draft payroll for this month'] as $prompt) {
            $this->actingAs($manager)
                ->postJson(route('chat.send'), ['prompt' => $prompt])
                ->assertOk()
                ->assertJsonPath('response.status', 'rbac_blocked');
        }

        // Tier 1: next week's shifts -> auto-commits to shifts table
        $shiftsBefore = Shift::count();
        $this->actingAs($admin)
            ->postJson(route('chat.send'), ['prompt' => "Schedule next week's shifts for Operations"])
            ->assertOk()
            ->assertJsonPath('response.status', 'tier1_auto_executed')
            ->assertJsonPath('response.fuzzy.autonomy_tier', 1);

        $this->assertGreaterThan($shiftsBefore, Shift::count());

        // Tier 2: attendance anomalies -> creates pending draft
        $this->actingAs($admin)
            ->postJson(route('chat.send'), ['prompt' => 'Check attendance anomalies for Operations'])
            ->assertOk()
            ->assertJsonPath('response.status', 'tier2_draft_created')
            ->assertJsonPath('response.fuzzy.autonomy_tier', 2);

        // Payroll always waits for approval, even with a low score
        $draftsBefore = PayrollDraft::count();
        $res = $this->actingAs($admin)
            ->postJson(route('chat.send'), ['prompt' => 'Draft payroll for this month'])
            ->assertOk()
            ->assertJsonPath('response.status', 'tier2_draft_created')
            ->assertJsonPath('response.fuzzy.autonomy_tier', 2);

        $this->assertGreaterThan($draftsBefore, PayrollDraft::count());

        $actionId = $res->json('response.action_request_id');
        $action = ActionRequest::findOrFail($actionId);

        $this->actingAs($manager)
            ->post(route('actions.approve', $action), ['review_comment' => 'Trying to approve'])
            ->assertForbidden();
        $this->assertSame('pending_approval', $action->fresh()->status);

        $this->actingAs($admin)
            ->post(route('actions.approve', $action), ['review_comment' => 'Verified statutory EPF/SOCSO'])
            ->assertRedirect();
        $this->assertSame('approved', $action->fresh()->status);
    }

    public function test_dashboard_hitl_reject_with_comment(): void
    {
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $tier2 = ActionRequest::where('status', 'pending_approval')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('actions.reject', $tier2), ['review_comment' => 'Employee had approved medical appointment'])
            ->assertRedirect();

        $tier2->refresh();
        $this->assertSame('rejected', $tier2->status);
        $this->assertSame('Employee had approved medical appointment', $tier2->review_comment);
    }

    public function test_tier1_leave_reschedule_and_cancel_leave_restores_balance(): void
    {
        $staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $tan = Employee::where('employee_code', 'EMP-005')->firstOrFail();
        $initialBalance = (int) $tan->annual_leave_balance;

        // Staff is blocked pre-SQL
        $this->actingAs($staff)
            ->postJson(route('chat.send'), [
                'prompt' => 'on 18 december tan wei ming will take an annual leave redo the scheduling for that day',
            ])
            ->assertOk()
            ->assertJsonPath('response.status', 'rbac_blocked');

        // HR Admin records annual leave for Tan Wei Ming on 18 Dec & rebalances Operations shifts
        $this->actingAs($admin)
            ->postJson(route('chat.send'), [
                'prompt' => 'on 18 december tan wei ming will take an annual leave redo the scheduling for that day',
            ])
            ->assertOk()
            ->assertJsonPath('response.status', 'tier1_auto_executed')
            ->assertJsonPath('response.intent', 'leave_and_reschedule')
            ->assertJsonPath('response.fuzzy.autonomy_tier', 1);

        $tan->refresh();
        $this->assertSame($initialBalance - 1, (int) $tan->annual_leave_balance);
        $this->assertDatabaseHas('attendance_logs', [
            'employee_id' => $tan->id,
            'attendance_date' => '2026-12-18 00:00:00',
            'status' => 'on_leave',
        ]);
        $this->assertDatabaseMissing('shifts', [
            'employee_id' => $tan->id,
            'shift_date' => '2026-12-18 00:00:00',
        ]);
        $this->assertSame(4, Shift::where('department_id', $tan->department_id)->whereDate('shift_date', '2026-12-18')->count());

        // Idempotency: re-running same leave prompt does NOT double-deduct
        $this->actingAs($admin)
            ->postJson(route('chat.send'), [
                'prompt' => 'on 18 december tan wei ming will take an annual leave redo the scheduling for that day',
            ])
            ->assertOk();
        $this->assertSame($initialBalance - 1, (int) $tan->fresh()->annual_leave_balance);

        // Cancel leave prompt refunds +1 annual leave & restores Tan Wei Ming to 18 Dec shift roster
        $this->actingAs($admin)
            ->postJson(route('chat.send'), [
                'prompt' => 'cancel the leave for tan wei ming on 18 december and rescheduled the shift',
            ])
            ->assertOk()
            ->assertJsonPath('response.status', 'tier1_auto_executed')
            ->assertJsonPath('response.intent', 'leave_cancel_and_reschedule')
            ->assertJsonPath('response.fuzzy.autonomy_tier', 1);

        $tan->refresh();
        $this->assertSame($initialBalance, (int) $tan->annual_leave_balance);
        $this->assertDatabaseMissing('attendance_logs', [
            'employee_id' => $tan->id,
            'attendance_date' => '2026-12-18 00:00:00',
            'status' => 'on_leave',
        ]);
        $this->assertDatabaseHas('shifts', [
            'employee_id' => $tan->id,
            'shift_date' => '2026-12-18 00:00:00',
        ]);
        $this->assertSame(5, Shift::where('department_id', $tan->department_id)->whereDate('shift_date', '2026-12-18')->count());

        // Idempotency: cancelling again does NOT over-refund
        $this->actingAs($admin)
            ->postJson(route('chat.send'), [
                'prompt' => 'cancel the leave for tan wei ming on 18 december and rescheduled the shift',
            ])
            ->assertOk()
            ->assertJsonPath('response.status', 'allowed');
        $this->assertSame($initialBalance, (int) $tan->fresh()->annual_leave_balance);
    }

    public function test_daily_attendance_simulator_is_progressive_and_caps_lateness_to_max_one_per_department(): void
    {
        $simulator = app(DailyAttendanceSimulationService::class);
        $opsDept = Employee::where('employee_code', 'EMP-001')->firstOrFail()->department_id;

        // Create 5 morning shifts (08:00-17:00) for Operations on 2026-12-21
        $opsStaff = Employee::where('department_id', $opsDept)->orderBy('employee_code')->get();
        foreach ($opsStaff as $emp) {
            Shift::updateOrCreate(
                ['employee_id' => $emp->id, 'shift_date' => '2026-12-21'],
                [
                    'department_id' => $opsDept,
                    'shift_type' => 'morning',
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'break_minutes' => 60,
                    'status' => 'scheduled',
                    'auto_generated' => true,
                ]
            );
        }

        // At 06:00 MYT: nobody has clocked in yet
        $simulator->syncUpToNow(Carbon::parse('2026-12-21 06:00:00', 'Asia/Kuala_Lumpur'), 0);
        $this->assertSame(0, AttendanceLog::whereDate('attendance_date', '2026-12-21')->count());

        // At 09:30 MYT: all 5 staff clocked in (on duty, actual_out still null), at most 1 late in OPS
        $simulator->syncUpToNow(Carbon::parse('2026-12-21 09:30:00', 'Asia/Kuala_Lumpur'), 0);
        $midDayLogs = AttendanceLog::whereDate('attendance_date', '2026-12-21')->get();
        $this->assertSame(5, $midDayLogs->count());
        $this->assertTrue($midDayLogs->every(fn ($l) => $l->actual_in !== null && $l->actual_out === null));
        $this->assertLessThanOrEqual(1, $midDayLogs->where('status', 'late')->count());

        // At 18:00 MYT: all 5 staff automatically clocked out around 17:00-17:17
        $simulator->syncUpToNow(Carbon::parse('2026-12-21 18:00:00', 'Asia/Kuala_Lumpur'), 0);
        $endDayLogs = AttendanceLog::whereDate('attendance_date', '2026-12-21')->get();
        $this->assertTrue($endDayLogs->every(fn ($l) => $l->actual_in !== null && $l->actual_out !== null));
        $this->assertLessThanOrEqual(1, $endDayLogs->where('status', 'late')->count());
    }
}
