<?php

namespace App\Services;

use App\Models\ActionRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Records which rows a roster action changed, and puts them back when HR Admin rolls it back.
 */
class ActionRollbackService
{
    /** These change without the record itself being different. */
    private const IGNORED_COLUMNS = ['created_at', 'updated_at', 'created_by_user_id'];

    private const BALANCES = ['annual_leave_balance', 'medical_leave_balance'];

    public function __construct(private readonly ActionAlertService $alerts) {}

    /**
     * @return array<string, array<int, array<string, mixed>>> rows by table and id
     */
    public function capture(Department $department, Carbon $from, Carbon $to, ?Employee $employee = null): array
    {
        $shifts = DB::table('shifts')
            ->whereDate('shift_date', '>=', $from->toDateString())
            ->whereDate('shift_date', '<=', $to->toDateString())
            ->where(fn ($q) => $q->where('department_id', $department->id)->when($employee, fn ($q) => $q->orWhere('employee_id', $employee->id)));

        $queries = ['shifts' => $shifts];

        if ($employee) {
            $queries['attendance_logs'] = DB::table('attendance_logs')
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', '>=', $from->toDateString())
                ->whereDate('attendance_date', '<=', $to->toDateString());
            $queries['staff_requests'] = DB::table('staff_requests')->select('id', 'status')->where('employee_id', $employee->id);
            $queries['employees'] = DB::table('employees')->select('id', ...self::BALANCES)->where('id', $employee->id);
        }

        return array_map(fn ($query) => $query->get()->keyBy('id')->map(fn (object $row) => (array) $row)->all(), $queries);
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $before
     * @param  array<string, array<int, array<string, mixed>>>  $after
     * @return array<string, list<array{id: int, before: array<string, mixed>|null, after: array<string, mixed>|null}>>
     */
    public function changes(array $before, array $after): array
    {
        $changes = [];

        foreach ($before as $table => $rows) {
            $changes[$table] = [];

            foreach (array_keys($rows + $after[$table]) as $id) {
                $old = $rows[$id] ?? null;
                $new = $after[$table][$id] ?? null;

                if (! $this->isSame($old, $new)) {
                    $changes[$table][] = ['id' => $id, 'before' => $old, 'after' => $new];
                }
            }
        }

        return $changes;
    }

    /**
     * @throws DomainException when something newer depends on the change
     */
    public function rollBack(ActionRequest $action, User $user): void
    {
        DB::transaction(function () use ($action, $user): void {
            $action = ActionRequest::whereKey($action->id)->lockForUpdate()->firstOrFail();

            if (! $action->canRollBack()) {
                throw new DomainException('This action cannot be rolled back, or it already was.');
            }

            // Roster actions take the same lock, so nothing changes between the check and the restore
            Department::whereKey($action->department_id)->lockForUpdate()->first();
            $snapshot = $action->snapshot;
            $this->ensureNothingDependsOnIt($snapshot, $user);

            foreach ($snapshot['changes'] as $table => $changes) {
                foreach ($changes as ['id' => $id, 'before' => $before, 'after' => $after]) {
                    match (true) {
                        $table === 'employees' => $this->restoreBalances($id, $before, $after),
                        $before === null => DB::table($table)->where('id', $id)->delete(),
                        $after === null => DB::table($table)->insert($before),
                        default => DB::table($table)->where('id', $id)->update($before),
                    };
                }
            }

            $action->update(['status' => ActionRequest::ROLLED_BACK, 'rolled_back_at' => now(), 'rolled_back_by_user_id' => $user->id]);

            AuditLog::create([
                'user_id' => $user->id,
                'action_request_id' => $action->id,
                'event_type' => 'rolled_back',
                'user_role' => $user->role,
                'intent' => $action->action_type,
                'rbac_scope_checked' => 'hr_admin',
                'risk_score' => $action->risk_score,
                'autonomy_tier' => $action->autonomy_tier,
                'status' => 'executed',
                'details' => "Rolled back Action #{$action->id} ({$action->title}). The original audit entry is kept.",
            ]);
        });

        $this->alerts->rolledBack($action->fresh(), $user);
    }

    /**
     * @param  array{from: string, to: string, changes: array<string, list<array<string, mixed>>>}  $snapshot
     */
    private function ensureNothingDependsOnIt(array $snapshot, User $user): void
    {
        if ($snapshot['from'] < today()->toDateString()) {
            throw new DomainException('The first date of this action has passed, so it cannot be rolled back.');
        }

        if (in_array($user->employee?->id, array_column($snapshot['changes']['employees'] ?? [], 'id'), true)) {
            throw new DomainException('You cannot roll back a change to your own leave. Ask another HR Admin.');
        }

        foreach ($snapshot['changes'] as $table => $changes) {
            if ($table === 'employees') {
                continue;
            }

            $columns = $table === 'staff_requests' ? ['id', 'status'] : ['*'];
            $current = DB::table($table)->select($columns)->whereIn('id', array_column($changes, 'id'))->get()->keyBy('id');

            foreach ($changes as $change) {
                if (! $this->isSame($change['after'], isset($current[$change['id']]) ? (array) $current[$change['id']] : null)) {
                    throw new DomainException('A newer change was made to the same records, so rolling back would overwrite it. Edit the roster instead.');
                }
            }
        }

        $shifts = collect($snapshot['changes']['shifts']);
        $hasClockedIn = DB::table('attendance_logs')
            ->whereIn('employee_id', $shifts->map(fn (array $change) => ($change['after'] ?? $change['before'])['employee_id'])->unique())
            ->whereDate('attendance_date', '>=', $snapshot['from'])
            ->whereDate('attendance_date', '<=', $snapshot['to'])
            ->whereNotNull('actual_in')
            ->exists();

        if ($hasClockedIn) {
            throw new DomainException('Somebody has already clocked in for one of these shifts, so it cannot be rolled back.');
        }

        $isRequested = StaffRequest::whereIn('status', StaffRequest::OPEN_STATUSES)
            ->where(fn ($q) => $q->whereIn('target_shift_id', $shifts->pluck('id'))->orWhereIn('swap_with_shift_id', $shifts->pluck('id')))
            ->exists();

        if ($isRequested) {
            throw new DomainException('A shift swap request is waiting on one of these shifts. Decide that request first.');
        }
    }

    /**
     * Only the days this action moved are returned, so later leave on other dates stays counted.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function restoreBalances(int $employeeId, array $before, array $after): void
    {
        $employee = Employee::withTrashed()->lockForUpdate()->findOrFail($employeeId);

        foreach (self::BALANCES as $column) {
            $balance = $employee->{$column} + $before[$column] - $after[$column];

            if ($balance < 0) {
                throw new DomainException("{$employee->full_name} no longer has enough leave balance for this rollback.");
            }

            $employee->{$column} = $balance;
        }

        $employee->save();
    }

    /**
     * @param  array<string, mixed>|null  $first
     * @param  array<string, mixed>|null  $second
     */
    private function isSame(?array $first, ?array $second): bool
    {
        if ($first === null || $second === null) {
            return $first === $second;
        }

        $clean = fn (array $row) => array_map(
            fn (mixed $value) => $value === null ? null : (string) $value,
            array_diff_key($row, array_flip(self::IGNORED_COLUMNS))
        );

        return $clean($first) == $clean($second);
    }
}
