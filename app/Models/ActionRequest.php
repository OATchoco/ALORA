<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActionRequest extends Model
{
    use SoftDeletes;

    public const PENDING_STATUSES = ['pending_approval', 'pending_hitl'];

    public const ROLLED_BACK = 'rolled_back';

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
        'snapshot',
        'reviewed_by_user_id',
        'review_comment',
        'reviewed_at',
        'rolled_back_at',
        'rolled_back_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'decimal:2',
            'autonomy_tier' => 'integer',
            'fuzzy_inputs' => 'array',
            'fuzzy_trace' => 'array',
            'payload' => 'array',
            'snapshot' => 'array',
            'rolled_back_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * A roster change that nobody carried out yet.
     */
    public function isRosterDraft(): bool
    {
        return ! empty($this->payload['draft']) && in_array($this->status, self::PENDING_STATUSES, true);
    }

    public function canRollBack(): bool
    {
        return array_filter($this->snapshot['changes'] ?? []) !== [] && in_array($this->status, ['auto_executed', 'approved'], true);
    }

    public function rolledBackBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rolled_back_by_user_id');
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
