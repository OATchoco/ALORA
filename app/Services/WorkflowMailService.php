<?php

namespace App\Services;

use App\Mail\AloraWorkflowMail;
use App\Models\ActionRequest;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WorkflowMailService
{
    /**
     * Dispatch a formal email when a Tier 2 Attendance Anomaly Coaching Draft is approved.
     */
    public function dispatchCoachingApprovedEmail(ActionRequest $actionRequest, User $reviewer): EmailLog
    {
        $notifyEmail = (string) config('mail.alora_notify_email');
        $flaggedCount = $actionRequest->payload['flagged_count'] ?? count($actionRequest->payload['rows'] ?? []);

        return $this->dispatchWorkflowEmail(
            recipientEmail: $notifyEmail,
            recipientName: 'HR Compliance & Operations',
            subject: "[ALORA HR] Tier 2 Coaching Advisory Approved — Action #{$actionRequest->id}",
            emailData: [
                'badge' => 'TIER 2 APPROVED · COACHING ADVISORY',
                'eyebrow' => 'ATTENDANCE ANOMALY FOLLOW-UP',
                'headline' => $actionRequest->title,
                'greeting' => 'Dear Operations & HR Team,',
                'intro' => "{$reviewer->name} ({$reviewer->roleLabel()}) has reviewed and approved the Tier 2 Attendance Anomaly Coaching Advisory covering {$flaggedCount} flagged staff member(s).",
                'details' => [
                    'Action ID' => "#{$actionRequest->id}",
                    'Approved By' => "{$reviewer->name} ({$reviewer->roleLabel()})",
                    'Fuzzy Risk Score' => number_format((float) $actionRequest->risk_score, 2)."/100 ({$actionRequest->tier_label})",
                    'Review Comment' => $actionRequest->review_comment ?: 'Approved for formal coaching follow-up.',
                ],
                'ctaUrl' => route('actions.show', $actionRequest),
                'ctaLabel' => 'Inspect Full Anomaly Report',
            ],
            actionRequestId: $actionRequest->id
        );
    }

    /**
     * Render, log to MySQL `email_logs`, and send via configured Laravel Mailer (with graceful fail-over).
     *
     * @param  array<string, mixed>  $emailData
     */
    public function dispatchWorkflowEmail(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        array $emailData,
        ?int $staffRequestId = null,
        ?int $actionRequestId = null
    ): EmailLog {
        $html = view('emails.workflow', $emailData)->render();
        $plainLines = array_filter([
            $emailData['headline'] ?? $subject,
            $emailData['greeting'] ?? '',
            $emailData['intro'] ?? '',
            ! empty($emailData['details']) ? collect($emailData['details'])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n") : '',
            ! empty($emailData['aiBrief']) ? "\nAI Decision Brief:\n".collect($emailData['aiBrief'])->map(fn ($v, $k) => "- {$k}: {$v}")->implode("\n") : '',
        ]);
        $plain = implode("\n\n", $plainLines);

        $driver = (string) config('mail.default', 'log');
        $smtpConfigured = $driver === 'smtp'
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'));

        $emailLog = EmailLog::create([
            'staff_request_id' => $staffRequestId,
            'action_request_id' => $actionRequestId,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'body_html' => $html,
            'body_text' => $plain,
            'mailer_driver' => $driver,
            'delivery_status' => 'logged_only',
        ]);

        if (! $smtpConfigured) {
            $emailLog->update([
                'error_message' => 'Saved to Email Outbox only. MAIL_USERNAME and MAIL_PASSWORD (Gmail App Password) are not set.',
            ]);

            return $emailLog;
        }

        try {
            Mail::to($recipientEmail, $recipientName)->send(new AloraWorkflowMail($subject, $emailData));
            $emailLog->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Email was not sent.', ['exception' => $e::class, 'password_length' => mb_strlen((string) config('mail.mailers.smtp.password'))]);
            $emailLog->update([
                'delivery_status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        return $emailLog->fresh();
    }

    /**
     * Re-attempt SMTP delivery for a logged email from the Email Outbox.
     * It goes to the current HR inbox, which can differ from the address the email was first logged for.
     */
    public function resendEmailLog(EmailLog $emailLog): EmailLog
    {
        $driver = (string) config('mail.default', 'log');
        $smtpConfigured = $driver === 'smtp'
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'));

        if (! $smtpConfigured) {
            $emailLog->update([
                'delivery_status' => 'logged_only',
                'error_message' => 'Not sent. Set MAIL_MAILER=smtp, MAIL_USERNAME and MAIL_PASSWORD (Gmail App Password) first.',
            ]);

            return $emailLog->fresh();
        }

        $emailLog->update(['recipient_email' => (string) config('mail.alora_notify_email')]);

        try {
            Mail::html($emailLog->body_html, function ($message) use ($emailLog): void {
                $message->to($emailLog->recipient_email, $emailLog->recipient_name)
                    ->subject($emailLog->subject);
            });
            $emailLog->update([
                'mailer_driver' => $driver,
                'delivery_status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Email was not sent.', ['exception' => $e::class, 'password_length' => mb_strlen((string) config('mail.mailers.smtp.password'))]);
            $emailLog->update([
                'delivery_status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        return $emailLog->fresh();
    }
}
