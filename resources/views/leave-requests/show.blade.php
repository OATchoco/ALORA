@extends('layouts.app')

@section('title', 'Leave Request #LR-'.$leaveRequest->id.' — ALORA')
@section('eyebrow', 'HR WORKFLOW · AI LEAVE ASSESSMENT')
@section('heading', 'Leave Request #LR-'.$leaveRequest->id.' · '.$leaveRequest->employee->full_name)
@section('subheading', ucfirst($leaveRequest->leave_type).' Leave for '.$leaveRequest->leave_date->format('l, d M Y').' · '.$leaveRequest->employee->department->name)

@section('content')
@php
    $a = $leaveRequest->ai_assessment ?? [];
    $anomalyLvl = $a['anomaly_level'] ?? 'CLEAN';
    $stPill = match($leaveRequest->status) {
        'approved' => 'bg-[#beff50] text-[#14140f]',
        'rejected' => 'bg-[#14140f] text-[#f5f5eb]',
        default => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
    };
@endphp

<div class="space-y-8 max-w-4xl">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('leave-requests.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to Leave Requests
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] {{ $stPill }}">
                {{ str_replace('_', ' ', $leaveRequest->status) }}
            </span>
            <span class="px-3.5 py-1 rounded-full bg-[#14140f] text-[#beff50] text-[11px] font-medium uppercase tracking-[0.1em] tabular-nums">
                Risk {{ number_format((float) $leaveRequest->risk_score, 2) }}/100 · T{{ $leaveRequest->autonomy_tier }}
            </span>
        </div>
    </div>

    <!-- Application Summary & 3-Factor AI Pre-Screening Brief -->
    <section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-6">
        <div class="grid sm:grid-cols-2 gap-4 text-[14px]">
            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Applicant</div>
                <div class="text-[18px] font-medium text-[#14140f] mt-1">{{ $leaveRequest->employee->full_name }}</div>
                <div class="text-[12px] text-[#6e6e64]">{{ $leaveRequest->employee->employee_code }} · {{ $leaveRequest->employee->position }} · {{ $leaveRequest->employee->department->name }}</div>
            </div>
            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Requested Date &amp; Type</div>
                <div class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $leaveRequest->leave_date->format('D, d M Y') }}</div>
                <div class="text-[12px] text-[#6e6e64]">{{ ucfirst($leaveRequest->leave_type) }} Leave · Reason: {{ $leaveRequest->reason }}</div>
            </div>
        </div>

        <!-- 3-Factor AI Cross-Check -->
        <div class="space-y-3">
            <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">ALORA 3-Factor Live MySQL Assessment</div>
            <div class="grid md:grid-cols-3 gap-4 text-[13px]">
                <div class="rounded-[18px] bg-[#ffffff] p-5 border border-[#d2d2c8] space-y-1">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">1. Leave Balance</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#14140f]">{{ $a['balance_before'] ?? 0 }} days</div>
                    <p class="text-[12px] text-[#6e6e64]">{{ ($a['sufficient_balance'] ?? true) ? 'Sufficient balance for 1-day deduction.' : 'Insufficient remaining leave balance.' }}</p>
                </div>
                <div class="rounded-[18px] {{ $anomalyLvl === 'HIGH' ? 'bg-[#14140f] text-[#f5f5eb]' : 'bg-[#ffffff] border border-[#d2d2c8] text-[#14140f]' }} p-5 space-y-1">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] {{ $anomalyLvl === 'HIGH' ? 'text-[#beff50]' : 'text-[#6e6e64]' }}">2. Attendance Anomalies</div>
                    <div class="text-[22px] font-medium tabular-nums">{{ $anomalyLvl }}</div>
                    <p class="text-[12px] {{ $anomalyLvl === 'HIGH' ? 'text-[#d2d2c8]' : 'text-[#6e6e64]' }}">{{ $a['anomaly_summary'] ?? 'No anomaly data.' }}</p>
                </div>
                <div class="rounded-[18px] bg-[#ffffff] p-5 border border-[#d2d2c8] space-y-1">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">3. Shift Coverage</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#14140f]">{{ $a['available_after'] ?? 0 }}/{{ $a['dept_total_staff'] ?? 0 }}</div>
                    <p class="text-[12px] text-[#6e6e64]">{{ $a['coverage_summary'] ?? '' }}</p>
                </div>
            </div>
            <div class="rounded-[18px] bg-[#beff50] px-5 py-4 text-[14px] font-medium text-[#14140f]">
                AI Recommendation: {{ $a['ai_recommendation'] ?? 'Review with HR policy.' }}
            </div>
        </div>

        <!-- HR Admin Decision Controls -->
        @if($leaveRequest->status === 'pending_review')
            @if(auth()->user()->isHrAdmin())
                <div class="grid md:grid-cols-2 gap-4 pt-5 border-t border-[#d2d2c8]">
                    <form method="POST" action="{{ route('leave-requests.approve', $leaveRequest) }}" class="space-y-2">
                        @csrf
                        <label for="approve-note" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Approval Note (Optional)</label>
                        <div class="flex gap-2.5">
                            <input id="approve-note" type="text" name="review_comment" placeholder="Approved after attendance & coverage check..."
                                   class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                            <button type="submit" class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap cursor-pointer">
                                Approve &amp; Rebalance
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('leave-requests.reject', $leaveRequest) }}" class="space-y-2">
                        @csrf
                        <label for="reject-note" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Decline Reason (Required)</label>
                        <div class="flex gap-2.5">
                            <input id="reject-note" type="text" name="review_comment" required placeholder="State reason for declining..."
                                   class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                            <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium whitespace-nowrap transition-colors cursor-pointer">
                                Decline
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="rounded-[18px] bg-[#ffffff] border border-[#d2d2c8] px-5 py-3.5 text-[13px] text-[#6e6e64]">
                    Pending review by <strong class="font-medium text-[#14140f]">HR Admin (Puan Nurul Huda)</strong>. You will receive an in-app alert and email once decided.
                </div>
            @endif
        @else
            <div class="rounded-[18px] bg-[#ffffff] border border-[#d2d2c8] p-5 text-[14px] space-y-1">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Final HR Decision</div>
                <div class="font-medium text-[#14140f]">
                    {{ strtoupper($leaveRequest->status) }} by {{ $leaveRequest->reviewedBy->name ?? 'HR Admin' }}
                    @if($leaveRequest->reviewed_at) · {{ $leaveRequest->reviewed_at->format('d M Y, H:i') }} @endif
                </div>
                <p class="text-[13px] text-[#6e6e64]">{{ $leaveRequest->review_comment }}</p>
            </div>
        @endif
    </section>

    <!-- Generated Formal Emails Linked to This Leave Request -->
    @if((auth()->user()->isManager() || auth()->user()->isHrAdmin()) && $leaveRequest->emailLogs->isNotEmpty())
        <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
            <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between">
                <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Generated Formal Emails ({{ $leaveRequest->emailLogs->count() }})</span>
                <a href="{{ route('emails.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">Open Email Outbox &rarr;</a>
            </div>
            <div class="divide-y divide-[#d2d2c8]">
                @foreach($leaveRequest->emailLogs as $mail)
                    <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-[13px]">
                        <div>
                            <div class="font-medium text-[#14140f]">{{ $mail->subject }}</div>
                            <div class="text-[12px] text-[#6e6e64]">To: {{ $mail->recipient_email }} · {{ $mail->created_at->format('d M Y, H:i') }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $mail->delivery_status === 'sent' ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#14140f] border border-[#d2d2c8]' }}">
                                {{ str_replace('_', ' ', $mail->delivery_status) }}
                            </span>
                            <a href="{{ route('emails.show', $mail) }}" class="px-3.5 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] text-[12px] font-medium text-[#14140f]">
                                Preview Email
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Mamdani Fuzzy Inference Trace -->
    @if(!empty($a['fuzzy_trace']))
        <section class="rounded-[28px] bg-[#f5f5eb] p-7 space-y-4">
            <h2 class="text-[18px] font-medium text-[#14140f]">Dynamic Mamdani Fuzzy Trace</h2>
            <ul class="space-y-2 text-[13px]">
                @foreach($a['fuzzy_trace'] as $rule)
                    <li class="rounded-[12px] bg-[#ffffff] p-3.5 flex items-center justify-between gap-3">
                        <span class="text-[#14140f]"><span class="font-medium">{{ $rule['id'] }}</span> · {{ $rule['rule'] }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[11px] font-medium tabular-nums shrink-0">&mu; = {{ $rule['firing_strength'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
