<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'action_url',
        'is_read',
        'read_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * What the bell and the alert banner show. The version changes whenever either of them would.
     *
     * @return array<string, mixed>
     */
    public static function summaryFor(?User $user): array
    {
        $notifications = collect();
        $unread = 0;

        if ($user) {
            try {
                $notifications = self::where('user_id', $user->id)->latest()->latest('id')->take(8)->get();
                $unread = self::where('user_id', $user->id)->where('is_read', false)->count();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return [
            'navNotifications' => $notifications,
            'unreadNotificationsCount' => $unread,
            'latestUnreadNotification' => $notifications->firstWhere('is_read', false),
            'notificationVersion' => ($user?->id ?? 0).'-'.($notifications->max('id') ?? 0).'-'.$unread,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
