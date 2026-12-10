<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with(['user', 'actionRequest'])->latest();

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->string('event_type')->toString());
        }

        if ($request->filled('user_role')) {
            $query->where('user_role', $request->string('user_role')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('prompt_text', 'like', $term)
                    ->orWhere('details', 'like', $term)
                    ->orWhere('intent', 'like', $term);
            });
        }

        $logs = $query->paginate(15)->withQueryString();
        $eventTypes = AuditLog::query()->select('event_type')->distinct()->orderBy('event_type')->pluck('event_type');

        return view('audit.index', [
            'logs' => $logs,
            'eventTypes' => $eventTypes,
            'filters' => $request->only(['event_type', 'user_role', 'status', 'search']),
        ]);
    }
}
