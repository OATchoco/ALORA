<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function poll(Request $request): JsonResponse
    {
        $summary = AppNotification::summaryFor($request->user());

        return response()->json([
            'version' => $summary['notificationVersion'],
            'bell' => view('partials.notification-bell', $summary)->render(),
            'banner' => view('partials.notification-banner', $summary)->render(),
        ]);
    }

    public function open(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return redirect()->to($notification->action_url ?: route('dashboard'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        AppNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
