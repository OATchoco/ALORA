<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'action_request_id',
        'event_type',
        'user_role',
        'intent',
        'rbac_scope_checked',
        'risk_score',
        'autonomy_tier',
        'status',
        'prompt_text',
        'details',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'decimal:2',
            'autonomy_tier' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionRequest(): BelongsTo
    {
        return $this->belongsTo(ActionRequest::class);
    }
}
