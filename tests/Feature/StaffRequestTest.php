<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StaffRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $manager;

    private User $admin;

    private User $peerAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        // A Wednesday; the following week has no public holiday
        $this->travelTo(Carbon::parse('2027-01-06 10:00:00'));
        $this->seed(DatabaseSeeder::class);

        $this->staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $this->manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $this->admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $this->peerAdmin = User::where('email', 'admin2@alora.demo')->firstOrFail();
    }

    public function test_manager_approval_deducts_leave_and_clears_the_roster(): void
    {
        $shift = $this->shift('EMP-002', '2027-01-12');
        $request = $this->submit($this->staff, $this->leave('2027-01-12', '2027-01-14'));

        $this->assertSame(StaffRequest::PENDING_MANAGER, $request->status);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->manager->id, 'type' => 'request_submitted']);
        $this->actingAs($this->manager)->get(route('dashboard'))->assertOk()->assertSee('Requests to Review (1)');

        $this->actingAs($this->manager)->post(route('requests.approve', $request))->assertSessionHasNoErrors();

        $this->assertSame(StaffRequest::APPROVED, $request->fresh()->status);
        $this->assertSame(11, $this->staff->employee->fresh()->annual_leave_balance);
        $this->assertSame('cancelled', $shift->fresh()->status);
        $this->assertSame(3, AttendanceLog::where('employee_id', $this->staff->employee->id)->where('status', 'on_leave')->count());
        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->staff->id, 'type' => 'request_approved']);
        $this->assertSame(0, AppNotification::where('type', 'request_submitted')->where('is_read', false)->count());
    }

    public function test_invalid_leave_is_refused(): void
    {
        $this->submit($this->staff, $this->leave('2027-01-12', '2027-01-12'));

        $this->assertRefused($this->leave('2027-01-05', '2027-01-05'), 'start_date');
        $this->assertRefused($this->leave('2027-01-12', '2027-01-13'), 'start_date');
        $this->assertRefused($this->leave('2027-01-15', '2027-01-14'), 'end_date');
        $this->assertRefused($this->leave('2027-01-16', '2027-01-17'), 'start_date');
        $this->assertRefused($this->leave('2027-02-01', '2027-02-26'), 'start_date');
        $this->assertSame(1, StaffRequest::count());
    }

    public function test_only_the_assigned_approver_can_decide(): void
    {
        $request = $this->submit($this->staff, $this->leave('2027-01-12', '2027-01-12'));
        $this->actingAs($this->staff)->post(route('requests.approve', $request))->assertForbidden();
        $this->actingAs($this->admin)->post(route('requests.approve', $request))->assertForbidden();

        $managerRequest = $this->submit($this->manager, $this->leave('2027-01-12', '2027-01-12'));
        $this->assertSame(StaffRequest::PENDING_HR, $managerRequest->status);
        $this->actingAs($this->manager)->post(route('requests.approve', $managerRequest))->assertForbidden();

        $adminRequest = $this->submit($this->admin, $this->leave('2027-01-12', '2027-01-12'));
        $this->actingAs($this->admin)->post(route('requests.approve', $adminRequest))->assertForbidden();
        $this->actingAs($this->peerAdmin)->post(route('requests.approve', $adminRequest))->assertSessionHasNoErrors();
        $this->assertSame(StaffRequest::APPROVED, $adminRequest->fresh()->status);
        $this->actingAs($this->staff)->get(route('requests.show', $adminRequest))->assertForbidden();
    }

    public function test_owner_can_edit_or_cancel_only_while_pending(): void
    {
        $request = $this->submit($this->staff, $this->leave('2027-01-12', '2027-01-12'));

        $this->actingAs($this->staff)->put(route('requests.update', $request), $this->leave('2027-01-13', '2027-01-13'))->assertSessionHasNoErrors();
        $this->assertSame('2027-01-13', $request->fresh()->start_date->toDateString());
        $this->actingAs($this->admin)->post(route('requests.cancel', $request))->assertForbidden();

        $this->actingAs($this->manager)->post(route('requests.reject', $request), ['review_notes' => 'Stock count week']);
        $this->assertSame(StaffRequest::REJECTED, $request->fresh()->status);
        $this->actingAs($this->staff)->post(route('requests.cancel', $request))->assertSessionHasErrors('status');
        $this->assertSame(14, $this->staff->employee->fresh()->annual_leave_balance);

        $second = $this->submit($this->staff, $this->leave('2027-01-14', '2027-01-14'));
        $this->actingAs($this->staff)->post(route('requests.cancel', $second))->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post(route('requests.approve', $second))->assertSessionHasErrors('status');
    }

    public function test_approved_swap_exchanges_both_shifts(): void
    {
        $own = $this->shift('EMP-002', '2027-01-12');
        $other = $this->shift('EMP-005', '2027-01-13');
        $request = $this->submit($this->staff, [
            'request_type' => 'shift_swap', 'target_shift_id' => $own->id, 'swap_with_shift_id' => $other->id, 'reason' => 'Family matters',
        ]);

        $this->actingAs($this->manager)->post(route('requests.approve', $request))->assertSessionHasNoErrors();

        $this->assertSame('EMP-005', $own->fresh()->employee->employee_code);
        $this->assertSame('EMP-002', $other->fresh()->employee->employee_code);
        $this->assertSame('swapped', $own->fresh()->status);
    }

    public function test_swap_is_refused_when_a_colleague_already_works_that_day(): void
    {
        $own = $this->shift('EMP-002', '2027-01-12');
        $other = $this->shift('EMP-005', '2027-01-13');
        $this->shift('EMP-005', '2027-01-12');

        $this->assertRefused([
            'request_type' => 'shift_swap', 'target_shift_id' => $own->id, 'swap_with_shift_id' => $other->id, 'reason' => 'Family matters',
        ], 'swap_with_shift_id');
    }

    public function test_normal_day_overtime_is_approved_by_the_manager(): void
    {
        $request = $this->submit($this->staff, $this->overtime('2027-01-05', 2));

        $this->actingAs($this->manager)->post(route('requests.approve', $request))->assertSessionHasNoErrors();

        $this->assertSame(StaffRequest::APPROVED, $request->fresh()->status);
        $this->assertNull($request->fresh()->manual_ot_amount);
        $this->assertRefused($this->overtime('2027-01-05', 1), 'start_date');
        $this->assertRefused($this->overtime('2027-01-07', 1), 'start_date');
        $this->assertRefused($this->overtime('2027-01-04', 6), 'overtime_hours');
    }

    public function test_overtime_eligibility_follows_base_salary_plus_allowance(): void
    {
        $employee = $this->staff->employee;

        $employee->update(['base_salary_rm' => 3700, 'allowance_rm' => 300]);
        $this->assertTrue($employee->fresh()->ot_eligible);

        $employee->update(['base_salary_rm' => 3701]);
        $this->assertFalse($employee->fresh()->ot_eligible);
        $this->assertRefused($this->overtime('2027-01-05', 2), 'overtime_hours');

        $employee->update(['ot_exception_reason' => 'Overtime pay agreed in contract']);
        $this->submit($this->staff, $this->overtime('2027-01-05', 2));
    }

    public function test_rest_day_overtime_needs_an_amount_from_hr(): void
    {
        $request = $this->submit($this->staff, $this->overtime('2027-01-03', 4));
        $this->assertSame('rest_day', $request->day_type);

        $this->actingAs($this->manager)->post(route('requests.approve', $request));
        $this->assertSame(StaffRequest::ESCALATED_HR, $request->fresh()->status);

        $this->actingAs($this->admin)->post(route('requests.approve', $request))->assertSessionHasErrors('manual_ot_amount');
        $this->actingAs($this->admin)->post(route('requests.approve', $request), ['manual_ot_amount' => 161.50])->assertSessionHasNoErrors();

        $this->assertSame(StaffRequest::APPROVED, $request->fresh()->status);
        $this->assertSame('161.50', $request->fresh()->manual_ot_amount);
    }

    public function test_overtime_above_104_hours_a_month_goes_to_hr_instead_of_being_refused(): void
    {
        $this->travelTo(Carbon::parse('2027-01-29 10:00:00'));
        StaffRequest::create([...$this->overtime('2027-01-04', 99), 'employee_id' => $this->staff->employee->id, 'end_date' => '2027-01-04', 'day_type' => 'normal', 'status' => StaffRequest::APPROVED]);

        // Exactly 104 hours is still paid at the normal rate
        $atLimit = $this->submit($this->staff, $this->overtime('2027-01-27', 5));
        $above = $this->submit($this->staff, $this->overtime('2027-01-28', 1));
        $this->actingAs($this->manager)->post(route('requests.approve', $atLimit))->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post(route('requests.approve', $above))->assertSessionHasNoErrors();

        $this->assertSame([StaffRequest::APPROVED, StaffRequest::ESCALATED_HR], [$atLimit->fresh()->status, $above->fresh()->status]);
        $this->actingAs($this->admin)->post(route('requests.approve', $above))->assertSessionHasErrors('manual_ot_amount');
        $this->actingAs($this->admin)->post(route('requests.approve', $above), ['manual_ot_amount' => 30])->assertSessionHasNoErrors();
        $this->assertSame('30.00', $above->fresh()->manual_ot_amount);
    }

    public function test_chat_submits_the_same_requests_as_the_form(): void
    {
        $this->shift('EMP-002', '2027-01-12');
        $this->shift('EMP-005', '2027-01-13');

        $this->chat($this->staff, 'Saya nak mohon cuti tanpa gaji 20-22 Januari 2027 sebab hal keluarga')
            ->assertJsonPath('response.status', 'request_submitted');
        $this->chat($this->staff, 'Swap my shift on 12 January with Tan Wei Ming on 13 January')
            ->assertJsonPath('response.status', 'request_submitted');
        $this->chat($this->staff, 'I want to claim 2 hours overtime for yesterday because of stock count')
            ->assertJsonPath('response.status', 'request_submitted');

        $leave = StaffRequest::where('request_type', 'leave')->sole();
        $this->assertSame(['unpaid', '2027-01-20', '2027-01-22', 'ai_chat', 'Hal keluarga'], [
            $leave->leave_category, $leave->start_date->toDateString(), $leave->end_date->toDateString(), $leave->input_channel, $leave->reason,
        ]);
        $this->assertSame(3, StaffRequest::count());

        $this->chat($this->staff, 'I want to apply annual leave on 5 January 2027')->assertJsonPath('response.status', 'allowed');
        $this->chat($this->staff, 'I want to cancel my leave on 20 January')->assertJsonPath('response.status', 'rbac_blocked');
        $this->assertSame(3, StaffRequest::count());
    }

    public function test_chat_cannot_be_used_to_skip_approval_of_own_leave_or_reach_another_team(): void
    {
        $this->chat($this->manager, 'On 12 January Hafiz will take annual leave, redo the scheduling')->assertJsonPath('response.status', 'rbac_blocked');
        $this->chat($this->manager, 'On 12 January Kavitha will take annual leave, redo the scheduling')->assertJsonPath('response.status', 'rbac_blocked');
        $this->assertSame(0, AttendanceLog::where('status', 'on_leave')->count());
    }

    public function test_cancelling_approved_unpaid_leave_does_not_add_annual_leave(): void
    {
        $request = $this->submit($this->staff, [...$this->leave('2027-01-12', '2027-01-12'), 'leave_category' => 'unpaid']);
        $this->actingAs($this->manager)->post(route('requests.approve', $request));

        $this->chat($this->admin, 'Cancel the leave for Aisyah Binti Rahman on 12 January and reschedule the shift')
            ->assertJsonPath('response.status', 'tier1_auto_executed');

        $this->assertSame(14, $this->staff->employee->fresh()->annual_leave_balance);
        $this->assertSame(StaffRequest::CANCELLED, $request->fresh()->status);
    }

    public function test_weekly_scheduling_keeps_leave_swapped_shifts_and_rest_days(): void
    {
        $swapped = $this->shift('EMP-005', '2027-01-11', ['status' => 'swapped', 'start_time' => '13:00:00', 'end_time' => '22:00:00']);
        $rest = $this->shift('EMP-004', '2027-01-11', ['is_rest_day' => true]);
        $request = $this->submit($this->staff, $this->leave('2027-01-12', '2027-01-12'));
        $this->actingAs($this->manager)->post(route('requests.approve', $request));

        $this->chat($this->admin, "Schedule next week's shifts for Operations")->assertJsonPath('response.status', 'tier1_auto_executed');

        $this->assertSame('swapped', $swapped->fresh()->status);
        $this->assertTrue($rest->fresh()->is_rest_day);
        $this->assertFalse(Shift::where('employee_id', $this->staff->employee->id)->whereDate('shift_date', '2027-01-12')->where('status', '!=', 'cancelled')->exists());
    }

    public function test_request_pages_open_for_every_role(): void
    {
        $request = $this->submit($this->staff, $this->leave('2027-01-12', '2027-01-12'));

        foreach ([$this->staff, $this->manager, $this->admin] as $user) {
            foreach ([route('requests.index'), route('requests.create'), route('requests.show', $request), route('dashboard'), route('chat.index'), route('shifts.index')] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }

        $this->actingAs($this->staff)->get(route('requests.edit', $request))->assertOk();
        $this->actingAs($this->manager)->get(route('emails.show', $request->emailLogs()->firstOrFail()))->assertOk()->assertSee($request->reference());
        $this->get('/leave-requests/1')->assertRedirect('/requests');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function submit(User $user, array $data): StaffRequest
    {
        $this->actingAs($user->fresh())->post(route('requests.store'), $data)->assertSessionHasNoErrors();

        return StaffRequest::latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertRefused(array $data, string $field): void
    {
        $this->actingAs($this->staff)->post(route('requests.store'), $data)->assertSessionHasErrors($field);
    }

    private function chat(User $user, string $prompt): TestResponse
    {
        return $this->actingAs($user)->postJson(route('chat.send'), ['prompt' => $prompt])->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function leave(string $start, string $end): array
    {
        return ['request_type' => 'leave', 'leave_category' => 'annual', 'start_date' => $start, 'end_date' => $end, 'reason' => 'Family matters'];
    }

    /**
     * @return array<string, mixed>
     */
    private function overtime(string $date, float $hours): array
    {
        return ['request_type' => 'overtime_claim', 'start_date' => $date, 'overtime_hours' => $hours, 'reason' => 'Stock count'];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function shift(string $employeeCode, string $date, array $attributes = []): Shift
    {
        $employee = Employee::where('employee_code', $employeeCode)->firstOrFail();

        return Shift::create([
            'employee_id' => $employee->id, 'department_id' => $employee->department_id, 'shift_date' => $date, 'shift_type' => 'morning',
            'start_time' => '08:00:00', 'end_time' => '17:00:00', 'break_minutes' => 60, 'status' => 'scheduled', 'auto_generated' => true, ...$attributes,
        ]);
    }
}
