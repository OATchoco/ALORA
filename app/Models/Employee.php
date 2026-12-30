<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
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
        'ot_eligible',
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
            'annual_leave_balance' => 'integer',
            'medical_leave_balance' => 'integer',
            'hired_at' => 'date',
        ];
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
