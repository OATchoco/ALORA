<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActionRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'requested_by_user_id',
        'department_id',
        'action_type',
        'title',
        'summary',
        'risk_score',
        'autonomy_tier',
        'tier_label',
        'status',
        'fuzzy_inputs',
        'fuzzy_trace',
        'payload',
        'reviewed_by_user_id',
        'review_comment',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'decimal:2',
            'autonomy_tier' => 'integer',
            'fuzzy_inputs' => 'array',
            'fuzzy_trace' => 'array',
            'payload' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function payrollDrafts(): HasMany
    {
        return $this->hasMany(PayrollDraft::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
