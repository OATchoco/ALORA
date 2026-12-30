<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PolicyDocument;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_employee_crud_and_rbac_enforcement(): void
    {
        $staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $dept = Department::firstOrFail();

        // Staff blocked from /employees; Manager can read (no salary column), cannot create/delete,
        // can edit OPS/ENG profiles without altering RM salary, and is blocked from editing HR staff
        $this->actingAs($staff)->get(route('employees.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('employees.index'))->assertOk()->assertDontSee('Base Salary (RM)');
        $this->actingAs($manager)->get(route('employees.create'))->assertForbidden();

        $opsEmp = Employee::where('employee_code', 'EMP-001')->firstOrFail();
        $hrEmp = Employee::where('employee_code', 'EMP-010')->firstOrFail();
        $originalSalary = (string) $opsEmp->base_salary_rm;

        $this->actingAs($manager)->get(route('employees.edit', $hrEmp))->assertForbidden();
        $this->actingAs($manager)->get(route('employees.edit', $opsEmp))
            ->assertOk()
            ->assertDontSee('name="base_salary_rm"', false);

        $this->actingAs($manager)->put(route('employees.update', $opsEmp), [
            'employee_code' => $opsEmp->employee_code,
            'department_id' => $opsEmp->department_id,
            'full_name' => $opsEmp->full_name,
            'email' => $opsEmp->email,
            'position' => 'Lead Operations Executive',
            'employment_status' => 'active',
            'base_salary_rm' => 99999.00, // Ignored by server-side RBAC
            'allowance_rm' => 9999.00,    // Ignored by server-side RBAC
            'annual_leave_balance' => $opsEmp->annual_leave_balance,
            'medical_leave_balance' => $opsEmp->medical_leave_balance,
            'hired_at' => $opsEmp->hired_at->toDateString(),
        ])->assertRedirect(route('employees.index'));

        $this->assertSame('Lead Operations Executive', $opsEmp->fresh()->position);
        $this->assertSame($originalSalary, (string) $opsEmp->fresh()->base_salary_rm);
        $this->actingAs($manager)->delete(route('employees.destroy', $opsEmp))->assertForbidden();

        // HR Admin full CRUD
        $this->actingAs($admin)->get(route('employees.index'))->assertOk()->assertSee('Base Salary (RM)');
        $this->actingAs($admin)->post(route('employees.store'), [
            'employee_code' => 'EMP-099',
            'department_id' => $dept->id,
            'full_name' => 'Nur Aina Binti Yusof',
            'email' => 'aina.yusof@alora.demo',
            'position' => 'Operations Analyst',
            'employment_status' => 'active',
            'base_salary_rm' => 4400.00,
            'allowance_rm' => 350.00,
            'annual_leave_balance' => 14,
            'medical_leave_balance' => 14,
            'hired_at' => '2026-01-15',
        ])->assertRedirect(route('employees.index'));

        $emp = Employee::where('employee_code', 'EMP-099')->firstOrFail();

        $this->actingAs($admin)->put(route('employees.update', $emp), [
            'employee_code' => 'EMP-099',
            'department_id' => $dept->id,
            'full_name' => 'Nur Aina Binti Yusof',
            'email' => 'aina.yusof@alora.demo',
            'position' => 'Senior Operations Analyst',
            'employment_status' => 'active',
            'base_salary_rm' => 4800.00,
            'allowance_rm' => 400.00,
            'annual_leave_balance' => 15,
            'medical_leave_balance' => 14,
            'hired_at' => '2026-01-15',
        ])->assertRedirect(route('employees.index'));

        $this->assertSame('Senior Operations Analyst', $emp->fresh()->position);
        $this->assertFalse($emp->fresh()->ot_eligible);

        $this->actingAs($admin)->delete(route('employees.destroy', $emp))
            ->assertRedirect(route('employees.index'));
        $this->assertSoftDeleted($emp);

        $this->actingAs($admin)->get(route('employees.index', ['status' => 'removed']))->assertOk()->assertSee($emp->full_name);
        $this->actingAs($manager)->post(route('employees.restore', $emp))->assertForbidden();
        $this->actingAs($admin)->post(route('employees.restore', $emp))->assertRedirect(route('employees.show', $emp));
        $this->assertNotSoftDeleted($emp);
    }

    public function test_policy_document_crud_with_pre_retrieval_rbac_and_rag_integration(): void
    {
        $staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();

        // Staff only sees public policies, cannot create
        $this->actingAs($staff)->get(route('policies.index'))
            ->assertOk()
            ->assertSee('POL-AL-01')
            ->assertDontSee('POL-PAY-01');
        $this->actingAs($staff)->get(route('policies.create'))->assertForbidden();

        // HR Admin creates a new public WFH policy
        $this->actingAs($admin)->post(route('policies.store'), [
            'code' => 'POL-WFH-01',
            'title' => 'Hybrid Remote Work Policy',
            'category' => 'conduct',
            'access_scope' => 'public',
            'keywords' => 'remote wfh hybrid home',
            'content' => 'Eligible employees may work from home up to 2 days per week with manager approval.',
        ])->assertRedirect(route('policies.index'));

        $policy = PolicyDocument::where('code', 'POL-WFH-01')->firstOrFail();

        // Immediately searchable in /chat RBAC-RAG for Staff!
        $this->actingAs($staff)->postJson(route('chat.send'), ['prompt' => 'What is the remote wfh policy?'])
            ->assertOk()
            ->assertJsonPath('response.status', 'allowed');

        // HR Admin updates and deletes policy
        $this->actingAs($admin)->put(route('policies.update', $policy), [
            'code' => 'POL-WFH-01',
            'title' => 'Hybrid Remote Work Policy v2',
            'category' => 'conduct',
            'access_scope' => 'manager',
            'keywords' => 'remote wfh hybrid',
            'content' => 'Updated hybrid policy for managers and team leads across all departments.',
        ])->assertRedirect(route('policies.index'));

        $this->assertSame('manager', $policy->fresh()->access_scope);

        $this->actingAs($admin)->delete(route('policies.destroy', $policy))
            ->assertRedirect(route('policies.index'));
        $this->assertDatabaseMissing('policy_documents', ['id' => $policy->id]);
    }

    public function test_shift_and_attendance_and_department_crud(): void
    {
        $manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();
        $emp = Employee::firstOrFail();

        // Shift CRUD (Manager allowed)
        $this->actingAs($manager)->post(route('shifts.store'), [
            'employee_id' => $emp->id,
            'shift_date' => '2026-12-20',
            'shift_type' => 'morning',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'break_minutes' => 60,
            'status' => 'scheduled',
        ])->assertRedirect(route('shifts.index'));

        $shift = Shift::whereDate('shift_date', '2026-12-20')->firstOrFail();

        $this->actingAs($manager)->put(route('shifts.update', $shift), [
            'employee_id' => $emp->id,
            'shift_date' => '2026-12-20',
            'shift_type' => 'afternoon',
            'start_time' => '13:00',
            'end_time' => '22:00',
            'break_minutes' => 60,
            'status' => 'completed',
        ])->assertRedirect(route('shifts.index'));
        $this->assertSame('afternoon', $shift->fresh()->shift_type);

        $this->actingAs($manager)->delete(route('shifts.destroy', $shift))->assertRedirect(route('shifts.index'));
        $this->assertDatabaseMissing('shifts', ['id' => $shift->id]);

        // Attendance integrity: Manager can log a MISSING clock-in (with reason), cannot duplicate, and CANNOT edit/delete
        $this->actingAs($manager)->post(route('attendance.store'), [
            'employee_id' => $emp->id,
            'attendance_date' => '2026-12-19',
            'scheduled_in' => '08:00',
            'actual_in' => '08:25',
            'actual_out' => '17:05',
            'status' => 'present',
            'remarks' => 'Forgot to clock in — verified by Manager',
        ])->assertRedirect(route('attendance.index'));

        $att = AttendanceLog::whereDate('attendance_date', '2026-12-19')->firstOrFail();
        $this->assertSame(25, $att->late_minutes);
        $this->assertSame('late', $att->status);

        // Manager cannot overwrite/duplicate an existing clock-in date, nor edit/delete any attendance record
        $this->actingAs($manager)->post(route('attendance.store'), [
            'employee_id' => $emp->id,
            'attendance_date' => '2026-12-19',
            'scheduled_in' => '08:00',
            'actual_in' => '07:55',
            'actual_out' => '17:00',
            'status' => 'present',
            'remarks' => 'Attempting duplicate',
        ])->assertSessionHasErrors('attendance_date');

        $this->actingAs($manager)->get(route('attendance.edit', $att))->assertForbidden();
        $this->actingAs($manager)->put(route('attendance.update', $att), [
            'employee_id' => $emp->id,
            'attendance_date' => '2026-12-19',
            'scheduled_in' => '08:00',
            'actual_in' => '07:55',
            'actual_out' => '17:00',
            'status' => 'present',
            'remarks' => 'Tamper attempt',
        ])->assertForbidden();
        $this->actingAs($manager)->delete(route('attendance.destroy', $att))->assertForbidden();

        // HR Admin (Super Admin) retains full Edit/Delete override capability on attendance records
        $this->actingAs($admin)->get(route('attendance.edit', $att))->assertOk();
        $this->actingAs($admin)->delete(route('attendance.destroy', $att))->assertRedirect(route('attendance.index'));
        $this->assertDatabaseMissing('attendance_logs', ['id' => $att->id]);

        // Department CRUD (HR Admin only)
        $this->actingAs($manager)->post(route('departments.store'), ['code' => 'FIN', 'name' => 'Finance'])->assertForbidden();

        $this->actingAs($admin)->post(route('departments.store'), [
            'code' => 'FIN',
            'name' => 'Finance & Audit',
            'description' => 'Budgeting and payroll governance.',
        ])->assertRedirect(route('departments.index'));

        $dept = Department::where('code', 'FIN')->firstOrFail();

        $this->actingAs($admin)->put(route('departments.update', $dept), [
            'code' => 'FIN',
            'name' => 'Finance & Compliance',
            'description' => 'Updated governance scope.',
        ])->assertRedirect(route('departments.index'));
        $this->assertSame('Finance & Compliance', $dept->fresh()->name);

        $this->actingAs($admin)->delete(route('departments.destroy', $dept))->assertRedirect(route('departments.index'));
        $this->assertDatabaseMissing('departments', ['id' => $dept->id]);
    }

    public function test_all_crud_show_detail_pages_and_rbac_enforcement(): void
    {
        $staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $manager = User::where('email', 'manager@alora.demo')->firstOrFail();
        $admin = User::where('email', 'admin@alora.demo')->firstOrFail();

        $emp = Employee::firstOrFail();
        $dept = Department::firstOrFail();
        $shift = Shift::firstOrFail();
        $att = AttendanceLog::firstOrFail();
        $publicPolicy = PolicyDocument::where('access_scope', 'public')->firstOrFail();
        $hrPolicy = PolicyDocument::where('access_scope', 'hr_admin')->firstOrFail();
        $action = ActionRequest::firstOrFail();

        // HR Admin can view every show page including confidential salary & hr_admin policy
        $this->actingAs($admin)->get(route('employees.show', $emp))->assertOk()->assertSee('Confidential Compensation');
        $this->actingAs($admin)->get(route('departments.show', $dept))->assertOk()->assertSee($dept->name);
        $this->actingAs($admin)->get(route('policies.show', $hrPolicy))->assertOk()->assertSee($hrPolicy->title);
        $this->actingAs($admin)->get(route('shifts.show', $shift))->assertOk()->assertSee($shift->employee->full_name);
        $this->actingAs($admin)->get(route('attendance.show', $att))->assertOk()->assertSee($att->employee->full_name);
        $this->actingAs($admin)->get(route('actions.show', $action))->assertOk()->assertSee($action->title);

        // Manager can view employee detail but salary is hidden
        $this->actingAs($manager)->get(route('employees.show', $emp))
            ->assertOk()
            ->assertSee('Compensation Hidden')
            ->assertDontSee('Confidential Compensation');

        // Staff can view public policy & weekly shift roster, but is blocked from hr_admin policy & employee profile
        $this->actingAs($staff)->get(route('policies.show', $publicPolicy))->assertOk()->assertSee($publicPolicy->title);
        $this->actingAs($staff)->get(route('policies.show', $hrPolicy))->assertForbidden();
        $this->actingAs($staff)->get(route('shifts.index'))->assertOk()->assertSee('ALORA ROSTER BOARD');
        $this->actingAs($staff)->get(route('shifts.show', $shift))->assertOk();
        $this->actingAs($staff)->get(route('employees.show', $emp))->assertForbidden();
    }
}
