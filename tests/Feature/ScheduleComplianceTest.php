<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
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

class ScheduleComplianceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Employee $tan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-06 10:00:00'));
        $this->seed(DatabaseSeeder::class);
        Shift::query()->delete();

        $this->admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $this->tan = Employee::where('employee_code', 'EMP-005')->firstOrFail();
    }

    public function test_a_standard_employee_stops_at_45_hours_a_week(): void
    {
        $this->roster('2027-01-11', 5);

        $this->save('2027-01-16', '08:00', '13:30', 30)->assertSessionHasNoErrors();
        Shift::whereDate('shift_date', '2027-01-16')->delete();
        $this->save('2027-01-16', '08:00', '14:30', 30)->assertSessionHasErrors('shift_date');

        $this->assertSame(5, Shift::count());
        $this->assertSame('blocked', AuditLog::where('event_type', 'policy_blocked')->sole()->status);
    }

    public function test_a_shift_worker_is_checked_on_the_three_week_average_and_the_long_rest(): void
    {
        $this->tan->update(['is_shift_worker' => true]);
        $this->roster('2027-01-11', 5);

        // 48 hours in one week, and the other two weeks are empty
        $this->save('2027-01-16', '08:00', '17:00', 60)->assertSessionHasNoErrors();
        // A seventh working day leaves less than 30 hours of rest in the week
        $this->save('2027-01-17', '08:00', '17:00', 60)->assertSessionHasErrors('shift_date');

        $this->roster('2027-01-18', 6);
        $this->roster('2027-01-25', 4);
        // 48 + 48 + 40 hours is above 135 in three weeks
        $this->save('2027-01-29', '08:00', '17:00', 60)->assertSessionHasErrors('shift_date');
    }

    public function test_daily_hours_and_the_break_are_checked(): void
    {
        $this->save('2027-01-12', '08:00', '21:30', 60)->assertSessionHasErrors('shift_date');
        $this->save('2027-01-12', '08:00', '14:00', 15)->assertSessionHasErrors('shift_date');
        $this->save('2027-01-12', '08:00', '13:00', 0)->assertSessionHasNoErrors();
    }

    public function test_the_chat_cannot_make_a_roster_that_breaks_the_limits(): void
    {
        foreach (['2027-01-16', '2027-01-17'] as $date) {
            $this->roster($date, 1);
        }

        $actions = ActionRequest::count();
        $this->actingAs($this->admin)->postJson(route('chat.send'), ['prompt' => "Schedule next week's shifts for Operations"])
            ->assertOk()
            ->assertJsonPath('response.status', 'policy_blocked');

        $this->assertSame([2, $actions], [Shift::count(), ActionRequest::count()]);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'policy_blocked', 'intent' => 'shift_scheduling', 'status' => 'blocked']);
    }

    public function test_the_shift_draft_button_copies_last_week_only_after_confirmation(): void
    {
        $this->roster('2027-01-04', 5);
        $target = ['department_id' => $this->tan->department_id, 'week' => '2027-01-11'];
        AttendanceLog::create(['employee_id' => $this->tan->id, 'attendance_date' => '2027-01-12', 'scheduled_in' => '08:00:00', 'status' => 'on_leave']);

        $manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $this->actingAs($manager)->get(route('shifts.draft', $target))->assertForbidden();

        $this->actingAs($this->admin)->get(route('shifts.draft', $target))->assertOk()->assertSee('Confirm 4 Shifts');
        $this->assertSame(5, Shift::count());

        $this->post(route('shifts.draft.store'), $target)->assertRedirect(route('shifts.index', ['week' => '2027-01-11', 'department_id' => $this->tan->department_id]));
        $this->assertSame(['2027-01-11', '2027-01-13', '2027-01-14', '2027-01-15'], Shift::whereDate('shift_date', '>=', '2027-01-11')->orderBy('shift_date')->get()->map(fn (Shift $shift) => $shift->shift_date->toDateString())->all());

        $action = ActionRequest::latest('id')->firstOrFail();
        $this->assertSame('auto_executed', $action->status);
        $this->post(route('actions.rollback', $action))->assertSessionHas('status');
        $this->assertSame(5, Shift::count());
    }

    private function roster(string $from, int $days): void
    {
        for ($day = 0; $day < $days; $day++) {
            Shift::create([
                'employee_id' => $this->tan->id, 'department_id' => $this->tan->department_id, 'shift_date' => Carbon::parse($from)->addDays($day)->toDateString(),
                'shift_type' => 'morning', 'start_time' => '08:00:00', 'end_time' => '17:00:00', 'break_minutes' => 60, 'status' => 'scheduled',
            ]);
        }
    }

    private function save(string $date, string $start, string $end, int $break): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('shifts.store'), [
            'employee_id' => $this->tan->id, 'shift_date' => $date, 'shift_type' => 'morning', 'start_time' => $start, 'end_time' => $end, 'break_minutes' => $break, 'status' => 'scheduled',
        ]);
    }
}
