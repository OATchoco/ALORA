<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\AppNotification;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GovernanceTest extends TestCase
{
    use RefreshDatabase;

    private const ROSTER_PROMPT = "Schedule next week's shifts for Operations";

    private const LEAVE_PROMPT = 'On 12 January 2027 Tan Wei Ming will take annual leave, redo the scheduling for that day';

    private User $manager;

    private User $admin;

    private User $peerAdmin;

    private Employee $tan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-06 10:00:00'));
        $this->seed(DatabaseSeeder::class);

        $this->manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $this->admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $this->peerAdmin = User::where('email', 'admin2@alora.demo')->firstOrFail();
        $this->tan = Employee::where('employee_code', 'EMP-005')->firstOrFail();
    }

    public function test_a_roster_can_be_rolled_back_once_by_hr_admin_only(): void
    {
        $before = Shift::count();
        $action = $this->ask(self::ROSTER_PROMPT, 'tier1_auto_executed');
        $this->assertSame($before + 25, Shift::count());

        $this->actingAs($this->manager)->post(route('actions.rollback', $action))->assertForbidden();
        $this->actingAs($this->peerAdmin)->get(route('actions.show', $action))->assertOk()->assertSee('Rollback')->assertSee('25 shift(s) added');
        $this->post(route('actions.rollback', $action))->assertSessionHas('status');

        $this->assertSame($before, Shift::count());
        $this->assertSame('rolled_back', $action->fresh()->status);
        $this->assertSame(['tier1_auto_executed', 'rolled_back'], AuditLog::where('action_request_id', $action->id)->orderBy('id')->pluck('event_type')->all());
        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->admin->id, 'type' => 'action_rolled_back']);
        $this->post(route('actions.rollback', $action))->assertSessionHas('error');
    }

    public function test_rolling_back_leave_returns_the_shift_and_the_balance(): void
    {
        $this->ask(self::ROSTER_PROMPT, 'tier1_auto_executed');
        $shift = $this->tanShift()->getAttributes();
        $action = $this->ask(self::LEAVE_PROMPT, 'tier1_auto_executed');
        $this->assertSame(11, $this->tan->fresh()->annual_leave_balance);

        // Leave taken on another day afterwards stays counted
        $this->tan->fresh()->decrement('annual_leave_balance', 2);
        $this->actingAs($this->admin)->post(route('actions.rollback', $action))->assertSessionHas('status');

        $this->assertSame(10, $this->tan->fresh()->annual_leave_balance);
        $this->assertSame($shift, $this->tanShift()->getAttributes());
        $this->assertSame(0, AttendanceLog::where('status', 'on_leave')->count());
    }

    public function test_a_newer_change_or_a_clock_in_stops_the_rollback(): void
    {
        $action = $this->ask(self::ROSTER_PROMPT, 'tier1_auto_executed');
        $shift = $this->tanShift();
        $shift->update(['start_time' => '09:00:00']);
        $this->actingAs($this->admin)->post(route('actions.rollback', $action))->assertSessionHas('error', fn (string $message) => str_contains($message, 'newer change'));

        $shift->update(['start_time' => json_decode($action->fresh()->getRawOriginal('snapshot'), true)['changes']['shifts'][0]['after']['start_time']]);
        $this->travelTo(Carbon::parse('2027-01-12 10:00:00'));
        $this->post(route('actions.rollback', $action))->assertSessionHas('error', fn (string $message) => str_contains($message, 'has passed') || str_contains($message, 'newer change'));
        $this->assertSame('auto_executed', $action->fresh()->status);
    }

    public function test_an_unclear_roster_request_waits_for_hr_admin(): void
    {
        $before = Shift::count();
        $action = $this->ask('Schedule the shifts for Operations', 'tier2_draft_created');

        $this->assertSame($before, Shift::count());
        $this->assertSame('pending_approval', $action->status);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->peerAdmin->id, 'type' => 'action_waiting']);

        $this->actingAs($this->manager)->post(route('actions.approve', $action), ['review_comment' => ''])->assertForbidden();
        $this->assertSame($before, Shift::count());

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee($action->title);
        $this->post(route('actions.approve', $action), ['review_comment' => ''])->assertSessionHas('status');
        $this->assertSame($before + 25, Shift::count());
        $this->assertSame('approved', $action->fresh()->status);
        $this->assertSame(0, AppNotification::where('type', 'action_waiting')->where('action_url', route('actions.show', $action, false))->where('is_read', false)->count());
        $this->assertTrue($action->fresh()->canRollBack());
    }

    public function test_a_draft_keeps_its_week_and_expires(): void
    {
        $action = $this->ask('Schedule the shifts for Operations', 'tier2_draft_created');

        $this->travelTo(Carbon::parse('2027-01-11 08:00:00'));
        $this->actingAs($this->admin)->post(route('actions.approve', $action), ['review_comment' => ''])->assertSessionHas('status');
        $this->assertTrue($this->tanShift() !== null);
        $this->assertFalse(Shift::whereDate('shift_date', '2027-01-19')->exists());

        $this->travelTo(Carbon::parse('2027-01-13 08:00:00'));
        $late = $this->ask('Schedule the shifts for Operations', 'tier2_draft_created');
        $this->travelTo(Carbon::parse('2027-01-20 08:00:00'));
        $this->actingAs($this->admin)->post(route('actions.approve', $late), ['review_comment' => ''])->assertSessionHas('error');
        $this->assertSame('pending_approval', $late->fresh()->status);
    }

    public function test_leave_that_leaves_the_team_short_needs_approval(): void
    {
        AttendanceLog::create(['employee_id' => Employee::where('employee_code', 'EMP-001')->value('id'), 'attendance_date' => '2027-01-12', 'scheduled_in' => '08:00:00', 'status' => 'on_leave']);

        $action = $this->ask(self::LEAVE_PROMPT, 'tier2_draft_created');

        $this->assertStringContainsString('2 of 5 in the team away', $action->payload['basis']['impact_magnitude']);
        $this->assertSame(12, $this->tan->fresh()->annual_leave_balance);
        $this->assertNull($action->snapshot);
    }

    public function test_attendance_counts_only_the_policy_window(): void
    {
        AttendanceLog::query()->delete();

        foreach (['2026-12-01' => 40, '2027-01-04' => 40, '2027-01-05' => 10] as $date => $minutes) {
            AttendanceLog::create(['employee_id' => $this->tan->id, 'attendance_date' => $date, 'scheduled_in' => '08:00:00', 'late_minutes' => $minutes, 'status' => 'late']);
        }

        $this->chat('Check attendance anomalies for Operations')->assertJsonPath('response.status', 'allowed')->assertJsonPath('response.action_request_id', null);

        AttendanceLog::where('late_minutes', 10)->update(['late_minutes' => 20]);
        $this->assertSame(1, $this->ask('Check attendance anomalies for Operations', 'tier2_draft_created')->payload['flagged_count']);
    }

    public function test_attendance_reports_missed_clock_outs_and_absences(): void
    {
        AttendanceLog::query()->delete();
        $log = fn (string $code, string $date, array $values) => AttendanceLog::create(['employee_id' => Employee::where('employee_code', $code)->value('id'), 'attendance_date' => $date, 'scheduled_in' => '08:00:00', ...$values]);
        $log('EMP-001', '2027-01-04', ['actual_in' => '08:00:00', 'status' => 'present']);
        $log('EMP-002', '2027-01-04', ['status' => 'absent']);
        $log('EMP-004', '2027-01-04', ['status' => 'on_leave']);
        // Still at work today, so the clock-out is not missing
        $log('EMP-005', '2027-01-06', ['actual_in' => '08:00:00', 'status' => 'present']);

        $this->actingAs($this->manager)->post(route('attendance.check'), [])->assertForbidden();
        $this->actingAs($this->admin)->post(route('attendance.check'), ['department_id' => $this->tan->department_id, 'from' => '2027-01-01', 'to' => '2027-01-06'])->assertSessionHas('status');

        $report = ActionRequest::latest('id')->firstOrFail();
        $this->assertSame(['EMP-001', 'EMP-002'], array_column($report->payload['rows'], 0));
        $this->assertSame([2, 'pending_approval'], [$report->autonomy_tier, $report->status]);
    }

    private function ask(string $prompt, string $status): ActionRequest
    {
        $response = $this->chat($prompt)->assertJsonPath('response.status', $status);

        return ActionRequest::findOrFail($response->json('response.action_request_id'));
    }

    private function chat(string $prompt): TestResponse
    {
        return $this->actingAs($this->admin)->postJson(route('chat.send'), ['prompt' => $prompt])->assertOk();
    }

    private function tanShift(): ?Shift
    {
        return Shift::where('employee_id', $this->tan->id)->whereDate('shift_date', '2027-01-12')->first();
    }
}
