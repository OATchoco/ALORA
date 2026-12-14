<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = LeaveRequest::with(['employee.department', 'requestedBy', 'reviewedBy', 'emailLogs'])
            ->latest();

        // Staff only ever sees their own leave requests
        if ($user->isStaff()) {
            $query->where('requested_by_user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('leave-requests.index', [
            'leaveRequests' => $query->paginate(12)->withQueryString(),
            'filters' => $request->only(['status']),
        ]);
    }

    public function show(Request $request, LeaveRequest $leaveRequest): View
    {
        $user = $request->user();

        if ($user->isStaff() && $leaveRequest->requested_by_user_id !== $user->id) {
            abort(403, 'You may only inspect your own leave applications.');
        }

        $leaveRequest->load(['employee.department', 'requestedBy', 'reviewedBy', 'emailLogs']);

        return view('leave-requests.show', [
            'leaveRequest' => $leaveRequest,
        ]);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest, LeaveWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->isHrAdmin(), 403, 'Only HR Admin can approve or reject leave applications.');

        if ($leaveRequest->status !== 'pending_review') {
            return back()->with('status', "Leave Request #{$leaveRequest->id} has already been {$leaveRequest->status}.");
        }

        $validated = $request->validate([
            'review_comment' => ['nullable', 'string', 'max:400'],
        ]);

        $emailLog = $workflow->approveLeaveRequest($leaveRequest, $request->user(), $validated['review_comment'] ?? null);

        $mailNote = $emailLog->delivery_status === 'sent'
            ? "Approval email delivered to {$emailLog->recipient_email}."
            : "Approval email logged in Email Outbox (target: {$emailLog->recipient_email}).";

        return redirect()->route('leave-requests.show', $leaveRequest)
            ->with('status', "Leave Request #{$leaveRequest->id} APPROVED. Balance deducted, shifts rebalanced, Staff notified. {$mailNote}");
    }

    public function reject(Request $request, LeaveRequest $leaveRequest, LeaveWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->isHrAdmin(), 403, 'Only HR Admin can approve or reject leave applications.');

        if ($leaveRequest->status !== 'pending_review') {
            return back()->with('status', "Leave Request #{$leaveRequest->id} has already been {$leaveRequest->status}.");
        }

        $validated = $request->validate([
            'review_comment' => ['required', 'string', 'min:3', 'max:400'],
        ]);

        $emailLog = $workflow->rejectLeaveRequest($leaveRequest, $request->user(), $validated['review_comment']);

        $mailNote = $emailLog->delivery_status === 'sent'
            ? "Decision email delivered to {$emailLog->recipient_email}."
            : "Decision email logged in Email Outbox (target: {$emailLog->recipient_email}).";

        return redirect()->route('leave-requests.show', $leaveRequest)
            ->with('status', "Leave Request #{$leaveRequest->id} DECLINED. Balance & shifts unchanged, Staff notified. {$mailNote}");
    }
}
