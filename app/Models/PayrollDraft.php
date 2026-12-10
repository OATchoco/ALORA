<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollDraft extends Model
{
    protected $fillable = [
        'employee_id',
        'action_request_id',
        'pay_period',
        'base_salary_rm',
        'allowance_rm',
        'leave_encashment_rm',
        'epf_deduction_rm',
        'socso_deduction_rm',
        'late_deduction_rm',
        'net_salary_rm',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'base_salary_rm' => 'decimal:2',
            'allowance_rm' => 'decimal:2',
            'leave_encashment_rm' => 'decimal:2',
            'epf_deduction_rm' => 'decimal:2',
            'socso_deduction_rm' => 'decimal:2',
            'late_deduction_rm' => 'decimal:2',
            'net_salary_rm' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function actionRequest(): BelongsTo
    {
        return $this->belongsTo(ActionRequest::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
