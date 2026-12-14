<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Services\LeaveWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function index(): View
    {
        $emails = EmailLog::with(['leaveRequest.employee', 'actionRequest'])
            ->latest()
            ->paginate(12);

        $smtpConfigured = config('mail.default') === 'smtp'
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'));

        return view('emails.index', [
            'emails' => $emails,
            'notifyEmail' => config('mail.alora_notify_email', 'afiqazman48@gmail.com'),
            'smtpConfigured' => $smtpConfigured,
        ]);
    }

    public function show(EmailLog $emailLog): View
    {
        $emailLog->load(['leaveRequest.employee.department', 'actionRequest']);

        return view('emails.show', [
            'emailLog' => $emailLog,
        ]);
    }

    public function resend(Request $request, EmailLog $emailLog, LeaveWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->isHrAdmin(), 403, 'Only HR Admin can resend workflow emails.');

        $updated = $workflow->resendEmailLog($emailLog);

        if ($updated->delivery_status === 'sent') {
            return back()->with('status', "Email #{$updated->id} successfully sent to {$updated->recipient_email} via Gmail SMTP!");
        }

        return back()->with('error', $updated->error_message ?: 'Could not send email via SMTP.');
    }
}
