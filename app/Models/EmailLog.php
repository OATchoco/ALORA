<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $fillable = [
        'staff_request_id',
        'action_request_id',
        'recipient_email',
        'recipient_name',
        'subject',
        'body_html',
        'body_text',
        'mailer_driver',
        'delivery_status',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * A Manager reads only emails about requests from the own team.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isHrAdmin() ? $query : $query->whereHas('staffRequest', fn (Builder $q) => $q->visibleTo($user));
    }

    public function staffRequest(): BelongsTo
    {
        return $this->belongsTo(StaffRequest::class);
    }

    public function actionRequest(): BelongsTo
    {
        return $this->belongsTo(ActionRequest::class);
    }
}
