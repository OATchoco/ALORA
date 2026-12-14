@extends('layouts.app')

@section('title', 'Email Preview #'.$emailLog->id.' — ALORA')
@section('eyebrow', 'HR WORKFLOW · GENERATED FORMAL EMAIL')
@section('heading', 'Email #'.$emailLog->id)
@section('subheading', $emailLog->subject)

@section('content')
<div class="space-y-8 max-w-4xl">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('emails.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">
            &larr; Back to Email Outbox
        </a>
        <div class="flex flex-wrap items-center gap-3">
            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] {{ $emailLog->delivery_status === 'sent' ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#14140f] text-[#beff50]' }}">
                {{ str_replace('_', ' ', $emailLog->delivery_status) }}
            </span>
            @if(auth()->user()->isHrAdmin())
                <form method="POST" action="{{ route('emails.resend', $emailLog) }}">
                    @csrf
                    <button type="submit" class="px-5 py-2 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium cursor-pointer">
                        Send / Resend via Gmail SMTP
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Envelope Metadata -->
    <section class="rounded-[28px] bg-[#f5f5eb] p-6 grid sm:grid-cols-3 gap-4 text-[13px]">
        <div class="rounded-[14px] bg-[#ffffff] p-4">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Recipient</div>
            <div class="font-medium text-[#14140f] mt-1">{{ $emailLog->recipient_email }}</div>
            <div class="text-[12px] text-[#6e6e64]">{{ $emailLog->recipient_name }}</div>
        </div>
        <div class="rounded-[14px] bg-[#ffffff] p-4">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Generated At</div>
            <div class="font-medium tabular-nums text-[#14140f] mt-1">{{ $emailLog->created_at->format('D, d M Y · H:i') }}</div>
            <div class="text-[12px] text-[#6e6e64]">Driver: {{ $emailLog->mailer_driver }}</div>
        </div>
        <div class="rounded-[14px] bg-[#ffffff] p-4">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Linked Record</div>
            <div class="font-medium text-[#14140f] mt-1">
                @if($emailLog->leaveRequest)
                    <a href="{{ route('leave-requests.show', $emailLog->leaveRequest) }}" class="border-b border-[#14140f]">Leave Request #LR-{{ $emailLog->leave_request_id }}</a>
                @elseif($emailLog->actionRequest)
                    <a href="{{ route('actions.show', $emailLog->actionRequest) }}" class="border-b border-[#14140f]">Action #{{ $emailLog->action_request_id }}</a>
                @else
                    System Dispatch
                @endif
            </div>
        </div>
        @if($emailLog->error_message)
            <div class="sm:col-span-3 rounded-[14px] bg-[#14140f] text-[#f5f5eb] px-5 py-3.5 text-[12px]">
                <strong class="text-[#beff50]">SMTP Note:</strong> {{ $emailLog->error_message }}
            </div>
        @endif
    </section>

    <!-- Rendered Formal HTML Email Preview -->
    <section class="rounded-[28px] border border-[#14140f] bg-[#f5f5eb] p-4 sm:p-6">
        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-3 px-2">Exact Formal Email Body</div>
        <iframe title="Formal Email Preview" srcdoc="{{ $emailLog->body_html }}" class="w-full min-h-[620px] rounded-[18px] bg-[#f5f5eb] border border-[#d2d2c8]"></iframe>
    </section>
</div>
@endsection
