<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    protected $fillable = [
        'employee_id',
        'department_id',
        'shift_date',
        'shift_type',
        'start_time',
        'end_time',
        'break_minutes',
        'is_rest_day',
        'status',
        'created_by_user_id',
        'auto_generated',
    ];

    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
            'break_minutes' => 'integer',
            'is_rest_day' => 'boolean',
            'auto_generated' => 'boolean',
        ];
    }

    /**
     * Working hours without the break. A rostered rest day has none.
     */
    public function netHours(): float
    {
        if ($this->is_rest_day) {
            return 0.0;
        }

        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);

        if ($end->lte($start)) {
            $end->addDay();
        }

        return round(max(0, $start->diffInMinutes($end) - $this->break_minutes) / 60, 1);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isHrAdmin() ? $query : $query->whereHas('employee', fn (Builder $q) => $q->visibleTo($user));
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
