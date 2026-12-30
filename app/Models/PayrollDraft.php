<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollDraft extends Model
{
    public const PENDING = 'draft_pending_hitl';

    public const APPROVED = 'approved_ready';

    public const REJECTED = 'rejected';

    protected $fillable = [
        'employee_id',
        'action_request_id',
        'pay_period',
        'period_lock',
        'base_salary_rm',
        'allowance_rm',
        'leave_encashment_rm',
        'overtime_rm',
        'unpaid_days_rm',
        'epf_deduction_rm',
        'socso_deduction_rm',
        'eis_deduction_rm',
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
            'overtime_rm' => 'decimal:2',
            'unpaid_days_rm' => 'decimal:2',
            'epf_deduction_rm' => 'decimal:2',
            'socso_deduction_rm' => 'decimal:2',
            'eis_deduction_rm' => 'decimal:2',
            'late_deduction_rm' => 'decimal:2',
            'net_salary_rm' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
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
