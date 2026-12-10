<?php

namespace App\Models;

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
        'status',
        'created_by_user_id',
        'auto_generated',
    ];

    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
            'break_minutes' => 'integer',
            'auto_generated' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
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
