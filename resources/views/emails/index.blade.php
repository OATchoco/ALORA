@extends('layouts.app')

@section('title', 'Email Outbox — ALORA')
@section('heading', 'Email Outbox')
@section('subheading', 'Every email ALORA has written, and whether it was sent to '.$notifyEmail.'.')

@section('content')
<div class="space-y-8">
    <!-- SMTP Connection Status Banner -->
    <section class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] p-6 sm:p-7 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $smtpConfigured ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#30302a] text-[#beff50]' }}">
                    {{ $smtpConfigured ? 'Gmail SMTP Live Active' : 'Local Outbox Preview Mode' }}
                </span>
                <span class="text-[12px] text-[#d2d2c8]">Target Inbox: <strong class="text-[#ffffff]">{{ $notifyEmail }}</strong></span>
            </div>
            <p class="text-[13px] text-[#d2d2c8]">
                @if($smtpConfigured)
                    Emails are sent to {{ $notifyEmail }} through Gmail, and a copy is kept here.
                @else
                    All formal HTML emails are generated and archived in MySQL (`email_logs`). Set <code>MAIL_USERNAME</code> and <code>MAIL_PASSWORD</code> (a 16-character Gmail App Password) to send them to {{ $notifyEmail }}.
                @endif
            </p>
        </div>
        <a href="{{ route('chat.index') }}" class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium whitespace-nowrap">
            Trigger Workflow in Chat &rarr;
        </a>
    </section>

    <!-- Email Logs Table -->
    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex items-center justify-between">
            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Dispatched &amp; Logged Emails</span>
            <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $emails->total() }} email(s)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Sent / Logged</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Recipient</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Subject</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Delivery</th>
                    <th class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8]">
                @forelse($emails as $mail)
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 whitespace-nowrap tabular-nums text-[#6e6e64]">{{ $mail->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $mail->recipient_email }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $mail->recipient_name }}</div>
                        </td>
                        <td class="px-4 py-4 font-medium text-[#14140f] max-w-md truncate">{{ $mail->subject }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $mail->delivery_status === 'sent' ? 'bg-[#beff50] text-[#14140f]' : ($mail->delivery_status === 'failed' ? 'bg-[#14140f] text-[#beff50]' : 'bg-[#f5f5eb] text-[#14140f] border border-[#d2d2c8]') }}">
                                {{ str_replace('_', ' ', $mail->delivery_status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('emails.show', $mail) }}" class="px-3.5 py-1.5 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">
                                View Email
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-[#6e6e64]">No workflow emails generated yet.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($emails->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">{{ $emails->links() }}</div>
        @endif
    </section>
</div>
@endsection
