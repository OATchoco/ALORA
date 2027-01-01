<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffRequest extends Model
{
    public const TYPE_LEAVE = 'leave';

    public const TYPE_SHIFT_SWAP = 'shift_swap';

    public const TYPE_OVERTIME = 'overtime_claim';

    public const PENDING_MANAGER = 'pending_manager';

    public const PENDING_HR = 'pending_hr_approval';

    public const ESCALATED_HR = 'escalated_hr';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    /** Employment (Limitation of Overtime Work) Regulations 1980. */
    public const MAX_OVERTIME_HOURS_PER_MONTH = 104;

    public const OPEN_STATUSES = [self::PENDING_MANAGER, self::PENDING_HR, self::ESCALATED_HR];

    protected $fillable = [
        'employee_id',
        'request_type',
        'leave_category',
        'start_date',
        'end_date',
        'target_shift_id',
        'swap_with_employee_id',
        'swap_with_shift_id',
        'overtime_hours',
        'manual_ot_amount',
        'payroll_draft_id',
        'day_type',
        'reason',
        'input_channel',
        'checks',
        'status',
        'reviewer_id',
        'review_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'overtime_hours' => 'decimal:1',
            'manual_ot_amount' => 'decimal:2',
            'checks' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function targetShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'target_shift_id');
    }

    public function swapWithEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'swap_with_employee_id')->withTrashed();
    }

    public function swapWithShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'swap_with_shift_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewer_id')->withTrashed();
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    /**
     * Own requests, swaps the user takes part in, the assigned team for a Manager, everything for HR Admin.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isHrAdmin()) {
            return $query;
        }

        $employeeId = $user->employee?->id;

        return $query->where(function (Builder $q) use ($user, $employeeId): void {
            $q->where('employee_id', $employeeId)->orWhere('swap_with_employee_id', $employeeId);

            if ($user->isManager()) {
                $q->orWhereHas('employee.department', fn (Builder $d) => $d->where('manager_user_id', $user->id));
            }
        });
    }

    /**
     * Requests waiting for this user's decision. Nobody reviews a request they take part in.
     */
    public function scopeReviewableBy(Builder $query, User $user): Builder
    {
        $employeeId = $user->employee?->id;

        return $query
            ->when($employeeId, fn (Builder $q) => $q
                ->where('employee_id', '!=', $employeeId)
                ->where(fn (Builder $s) => $s->whereNull('swap_with_employee_id')->orWhere('swap_with_employee_id', '!=', $employeeId)))
            ->where(function (Builder $q) use ($user): void {
                $q->where(fn (Builder $m) => $m
                    ->where('status', self::PENDING_MANAGER)
                    ->whereHas('employee.department', fn (Builder $d) => $d->where('manager_user_id', $user->id)));

                if ($user->isHrAdmin()) {
                    $q->orWhereIn('status', [self::PENDING_HR, self::ESCALATED_HR]);
                }
            });
    }

    public function isReviewableBy(User $user): bool
    {
        return self::query()->whereKey($this->id)->reviewableBy($user)->exists();
    }

    /**
     * The owner may still edit or cancel until the first decision has been made.
     */
    public function isEditableBy(User $user): bool
    {
        return $user->employee?->id === $this->employee_id
            && in_array($this->status, [self::PENDING_MANAGER, self::PENDING_HR], true);
    }

    /**
     * Rest day and public holiday work, and a month above the overtime limit, are never paid at the automatic 1.5x rate.
     */
    public function needsHrCalculation(): bool
    {
        return $this->request_type === self::TYPE_OVERTIME
            && ($this->day_type !== 'normal' || $this->monthOvertimeHours() > self::MAX_OVERTIME_HOURS_PER_MONTH);
    }

    /**
     * Hours of this claim, the approved claims and the earlier open claims of the same month.
     */
    public function monthOvertimeHours(): float
    {
        return (float) $this->overtime_hours + (float) self::where('employee_id', $this->employee_id)
            ->where('request_type', self::TYPE_OVERTIME)
            ->whereKeyNot($this->id)
            ->where(fn (Builder $q) => $q
                ->where('status', self::APPROVED)
                ->orWhere(fn (Builder $open) => $open->whereIn('status', self::OPEN_STATUSES)->where('id', '<', $this->id)))
            ->whereDate('start_date', '>=', $this->start_date->copy()->startOfMonth()->toDateString())
            ->whereDate('start_date', '<=', $this->start_date->copy()->endOfMonth()->toDateString())
            ->sum('overtime_hours');
    }

    public function reference(): string
    {
        return "#SR-{$this->id}";
    }

    public function typeLabel(): string
    {
        return match ($this->request_type) {
            self::TYPE_SHIFT_SWAP => 'Shift Swap',
            self::TYPE_OVERTIME => 'Overtime Claim',
            default => match ($this->leave_category) {
                'sick' => 'Sick (Medical) Leave',
                'unpaid' => 'Unpaid Leave',
                default => 'Annual Leave',
            },
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING_MANAGER => 'Pending Manager',
            self::PENDING_HR => 'Pending HR Approval',
            self::ESCALATED_HR => 'Escalated to HR',
            default => ucfirst($this->status),
        };
    }

    public function periodLabel(): string
    {
        $start = $this->start_date->format('D, d M Y');

        return $this->start_date->equalTo($this->end_date) ? $start : $start.' to '.$this->end_date->format('D, d M Y');
    }

    public function detailLabel(): string
    {
        return match ($this->request_type) {
            self::TYPE_SHIFT_SWAP => 'With '.($this->swapWithEmployee->full_name ?? 'former employee'),
            self::TYPE_OVERTIME => rtrim(rtrim((string) $this->overtime_hours, '0'), '.').' hour(s) · '.($this->day_type === 'normal' ? 'normal day' : str_replace('_', ' ', (string) $this->day_type)),
            default => $this->periodLabel(),
        };
    }
}
