<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\PayrollDraft;
use App\Models\StaffRequest;
use App\Models\StatutoryRate;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $manager;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-20 10:00:00'));
        $this->seed(DatabaseSeeder::class);

        $this->staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $this->manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $this->admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        AttendanceLog::query()->delete();
    }

    /**
     * Rows copied from the KWSP Third Schedule (1 October 2025) and the PERKESO Act 4 and Act 800 tables.
     *
     * @return list<array{string, float, float}>
     */
    public static function officialRows(): array
    {
        return [
            ['epf', 1150, 128], ['epf', 3250, 359], ['epf', 19950, 2200],
            ['socso', 5650, 28.25], ['socso', 5850, 29.25], ['socso', 6000, 29.75], ['socso', 9000, 29.75],
            ['eis', 2950, 5.90], ['eis', 3000, 5.90], ['eis', 3000.01, 6.10], ['eis', 9000, 11.90],
        ];
    }

    #[DataProvider('officialRows')]
    public function test_contributions_match_the_official_tables(string $scheme, float $wages, float $expected): void
    {
        $rate = StatutoryRate::where('scheme', $scheme)->get()->first(fn (StatutoryRate $rate) => $rate->covers($wages));

        $this->assertEqualsWithDelta($expected, $rate->employeeShare($wages), 0.001);
    }

    public function test_draft_adds_approved_overtime_and_only_epf_leaves_it_out(): void
    {
        $claim = $this->claim(['overtime_hours' => 2]);
        $waiting = $this->claim(['start_date' => '2027-01-12', 'end_date' => '2027-01-12', 'status' => StaffRequest::PENDING_MANAGER]);

        $this->draftPayroll()->assertJsonPath('response.status', 'tier2_draft_created');
        $draft = $this->currentDraft();

        // RM3,500 / 26 / 8 x 1.5 x 2 hours. EPF is on RM3,500, SOCSO and EIS are on RM3,550.48
        $this->assertSame(
            ['50.48', '385.00', '17.75', '7.10', '3140.63'],
            [$draft->overtime_rm, $draft->epf_deduction_rm, $draft->socso_deduction_rm, $draft->eis_deduction_rm, $draft->net_salary_rm]
        );
        $this->assertSame($draft->id, $claim->fresh()->payroll_draft_id);
        $this->assertNull($waiting->fresh()->payroll_draft_id);
    }

    public function test_rest_day_overtime_uses_the_amount_entered_by_hr(): void
    {
        $this->claim(['day_type' => 'rest_day', 'manual_ot_amount' => 269.23]);
        $this->draftPayroll();

        $this->assertSame('269.23', $this->currentDraft()->overtime_rm);
    }

    public function test_unpaid_leave_and_lateness_of_this_month_reduce_the_pay(): void
    {
        $this->claim(['request_type' => 'leave', 'leave_category' => 'unpaid', 'start_date' => '2027-01-12', 'end_date' => '2027-01-13', 'day_type' => null, 'overtime_hours' => null]);
        foreach (['2026-12-15' => 300, '2027-01-07' => 40, '2027-01-08' => 50] as $date => $minutes) {
            AttendanceLog::create(['employee_id' => $this->staff->employee->id, 'attendance_date' => $date, 'scheduled_in' => '08:00:00', 'late_minutes' => $minutes, 'status' => 'late']);
        }
        $this->draftPayroll();

        // RM3,500 x 2 of 31 days, and 90 minutes at RM16.83 an hour
        $this->assertSame(['225.81', '25.24'], [$this->currentDraft()->unpaid_days_rm, $this->currentDraft()->late_deduction_rm]);
    }

    public function test_a_month_has_one_draft_until_it_is_rejected(): void
    {
        $claim = $this->claim();
        $first = $this->draftPayroll()->json('response.action_request_id');
        $count = PayrollDraft::count();

        $this->draftPayroll()->assertJsonPath('response.status', 'allowed')->assertJsonPath('response.action_request_id', $first);
        $this->assertSame($count, PayrollDraft::count());

        $this->post(route('actions.reject', $first), ['review_comment' => 'Wrong overtime'])->assertRedirect();
        $this->assertNull($claim->fresh()->payroll_draft_id);

        $second = $this->draftPayroll()->assertJsonPath('response.status', 'tier2_draft_created')->json('response.action_request_id');
        $this->post(route('actions.approve', $second), ['review_comment' => ''])->assertRedirect();
        $this->assertSame(PayrollDraft::APPROVED, $this->currentDraft()->status);

        // Removing the approved action from the history does not open the month again
        $this->delete(route('actions.destroy', $second))->assertRedirect();
        $this->assertSoftDeleted(ActionRequest::withTrashed()->find($second));
        $this->draftPayroll()->assertJsonPath('response.status', 'allowed');
    }

    public function test_a_month_without_a_statutory_rate_is_refused(): void
    {
        StatutoryRate::where('scheme', 'eis')->update(['effective_to' => '2026-12-31']);
        $count = PayrollDraft::count();

        $this->assertStringContainsString('EIS', $this->draftPayroll()->assertJsonPath('response.status', 'allowed')->json('response.message'));
        $this->assertSame($count, PayrollDraft::count());
    }

    public function test_only_hr_admin_manages_rates_and_dates_cannot_overlap(): void
    {
        $eis = StatutoryRate::where('scheme', 'eis')->firstOrFail();
        $new = [
            'scheme' => 'eis', 'wage_from' => 0, 'wage_to' => null, 'band_width' => 100, 'employee_rate' => 0.3, 'wage_ceiling' => 6000,
            'effective_from' => '2027-01-01', 'effective_to' => null, 'source_url' => 'https://www.perkeso.gov.my/',
        ];

        $this->actingAs($this->manager)->get(route('statutory-rates.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('statutory-rates.index'))->assertOk()->assertSee('EPF (KWSP)');
        $this->post(route('statutory-rates.store'), $new)->assertSessionHasErrors('effective_from');

        $this->put(route('statutory-rates.update', $eis), [...$new, 'employee_rate' => 0.2, 'effective_from' => '2024-10-01', 'effective_to' => '2026-12-31'])->assertSessionHasNoErrors();
        $this->post(route('statutory-rates.store'), $new)->assertSessionHasNoErrors();
        $this->draftPayroll();

        // RM3,450 (middle of the band) x 0.3%
        $this->assertSame('10.35', $this->currentDraft()->eis_deduction_rm);
    }

    public function test_only_approved_payroll_can_be_exported_and_seen_as_a_payslip(): void
    {
        $this->actingAs($this->manager)->post(route('payroll.draft'), ['month' => '2027-01'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('payroll.draft'), ['month' => '2027-01'])->assertRedirect();
        $batch = ActionRequest::latest('id')->firstOrFail();

        $this->get(route('payroll.export', $batch))->assertNotFound();
        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk()->assertDontSee('My Payslips');

        $this->actingAs($this->admin)->post(route('actions.approve', $batch), ['review_comment' => ''])->assertRedirect(route('actions.show', $batch));
        $csv = $this->get(route('payroll.export', $batch))->assertOk()->streamedContent();
        $this->assertStringContainsString($this->staff->employee->full_name, $csv);
        $this->assertStringContainsString($this->currentDraft()->net_salary_rm, $csv);

        $this->actingAs($this->manager)->get(route('payroll.export', $batch))->assertForbidden();
        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk()->assertSee('My Payslips')->assertSee('2027-01');
    }

    public function test_a_month_without_a_year_is_the_latest_one_that_has_started(): void
    {
        $this->actingAs($this->admin)->postJson(route('chat.send'), ['prompt' => 'Draft payroll for November'])->assertOk()->assertJsonPath('response.status', 'tier2_draft_created');
        $this->assertTrue(PayrollDraft::where('period_lock', '2026-11')->exists());

        $this->postJson(route('chat.send'), ['prompt' => 'Draft payroll for November 2027'])->assertOk()->assertJsonPath('response.status', 'allowed');
        $this->assertFalse(PayrollDraft::where('period_lock', '2027-11')->exists());
    }

    private function draftPayroll(): TestResponse
    {
        return $this->actingAs($this->admin)->postJson(route('chat.send'), ['prompt' => 'Draft payroll for this month'])->assertOk();
    }

    private function currentDraft(): PayrollDraft
    {
        return PayrollDraft::where('employee_id', $this->staff->employee->id)->where('period_lock', '2027-01')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function claim(array $attributes = []): StaffRequest
    {
        return StaffRequest::create([
            'employee_id' => $this->staff->employee->id, 'request_type' => StaffRequest::TYPE_OVERTIME, 'start_date' => '2027-01-11', 'end_date' => '2027-01-11',
            'overtime_hours' => 2, 'day_type' => 'normal', 'reason' => 'Stock count', 'status' => StaffRequest::APPROVED, ...$attributes,
        ]);
    }
}
