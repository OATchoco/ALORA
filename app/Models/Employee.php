<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    /**
     * Employment Act 1955, First Schedule, paragraph 1A (P.U. (A) 262/2022): the overtime
     * provisions do not apply to a person whose wages exceed this amount a month.
     */
    public const OT_WAGE_LIMIT_RM = 4000;

    protected $fillable = [
        'employee_code',
        'user_id',
        'department_id',
        'full_name',
        'email',
        'position',
        'employment_status',
        'base_salary_rm',
        'allowance_rm',
        'ot_exception_reason',
        'is_shift_worker',
        'annual_leave_balance',
        'medical_leave_balance',
        'hired_at',
    ];

    protected function casts(): array
    {
        return [
            'base_salary_rm' => 'decimal:2',
            'allowance_rm' => 'decimal:2',
            'ot_eligible' => 'boolean',
            'is_shift_worker' => 'boolean',
            'annual_leave_balance' => 'integer',
            'medical_leave_balance' => 'integer',
            'hired_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Employee $employee): void {
            $employee->ot_eligible = $employee->monthlyWages() <= self::OT_WAGE_LIMIT_RM || filled($employee->ot_exception_reason);
        });
    }

    /**
     * Base salary plus the fixed cash allowance, because "wages" in the Act is wider than basic pay.
     */
    public function monthlyWages(): float
    {
        return round((float) $this->base_salary_rm + (float) $this->allowance_rm, 2);
    }

    /**
     * Everybody for HR Admin, the assigned team for a Manager, and always the user's own record.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isHrAdmin() ? $query : $query->where(fn (Builder $q) => $q
            ->where('employees.user_id', $user->id)
            ->when($user->isManager(), fn (Builder $team) => $team->orWhereHas('department', fn (Builder $d) => $d->where('manager_user_id', $user->id))));
    }

    public function isVisibleTo(User $user): bool
    {
        return self::withTrashed()->whereKey($this->id)->visibleTo($user)->exists();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function staffRequests(): HasMany
    {
        return $this->hasMany(StaffRequest::class);
    }

    public function payrollDrafts(): HasMany
    {
        return $this->hasMany(PayrollDraft::class);
    }
}
