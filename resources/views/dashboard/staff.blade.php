@extends('layouts.app')

@section('title', 'My Dashboard — ALORA')
@section('eyebrow', 'EMPLOYEE SELF-SERVICE · PERSONAL PORTAL')
@section('heading', 'Welcome, '.auth()->user()->name)
@section('subheading', ($employee ? $employee->employee_code.' · '.$employee->position.' · '.$employee->department->name : auth()->user()->job_title).' — Personal leave, shifts, attendance, and month-to-date earned pay.')

@section('content')
<div class="space-y-10">
    @include('dashboard.partials.personal-overview')

    <!-- My Leave Applications Tracker -->
    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">My Leave Applications</h2>
                <p class="text-[12px] text-[#6e6e64] mt-0.5">Apply via Agent Chat — HR receives an automated email &amp; live alert, then reviews against your attendance record.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('leave-requests.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">All Requests</a>
                <a href="{{ route('chat.index') }}" class="px-4 py-2 rounded-full bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[12px] font-medium whitespace-nowrap">+ Apply via Chat</a>
            </div>
        </div>
        <div class="divide-y divide-[#d2d2c8]">
            @forelse($myLeaveRequests ?? collect() as $lr)
                @php
                    $lrBadge = match($lr->status) {
                        'approved' => 'bg-[#beff50] text-[#14140f]',
                        'rejected' => 'bg-[#14140f] text-[#f5f5eb]',
                        default => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
                    };
                @endphp
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-[13px]">
                    <div class="space-y-0.5">
                        <div class="font-medium text-[#14140f]">
                            #LR-{{ $lr->id }} · {{ ucfirst($lr->leave_type) }} Leave · {{ $lr->leave_date->format('D, d M Y') }}
                        </div>
                        <div class="text-[12px] text-[#6e6e64]">
                            Reason: {{ $lr->reason }}
                            @if($lr->review_comment) · <strong class="font-medium text-[#14140f]">HR Note:</strong> {{ $lr->review_comment }} @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $lrBadge }}">
                            {{ str_replace('_', ' ', $lr->status) }}
                        </span>
                        <a href="{{ route('leave-requests.show', $lr) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] text-[12px] font-medium text-[#14140f]">View</a>
                    </div>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-[13px] text-[#6e6e64]">
                    No leave applications submitted yet. Try asking ALORA in Agent Chat: <em>"I want to apply annual leave on 18 December due to family matters"</em>.
                </div>
            @endforelse
        </div>
    </section>

    <!-- Public HR Policies & Ask ALORA CTA -->
    <section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Public HR Policies · Scope: public</div>
                <h2 class="text-[24px] font-medium tracking-[-0.02em] text-[#14140f]">Company Guidelines &amp; AI Assistant</h2>
            </div>
            <a href="{{ route('chat.index') }}"
               class="px-6 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap transition-colors">
                Ask ALORA in Agent Chat &rarr;
            </a>
        </div>

        <div class="grid md:grid-cols-3 gap-4">
            @foreach($publicPolicies as $pol)
                <article class="rounded-[18px] bg-[#ffffff] p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $pol->code }}</span>
                        <h3 class="text-[16px] font-medium text-[#14140f]">{{ $pol->title }}</h3>
                        <p class="text-[13px] text-[#6e6e64] line-clamp-3 leading-[1.5]">{{ $pol->content }}</p>
                    </div>
                    <div>
                        <a href="{{ route('policies.show', $pol) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Read policy &rarr;</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <!-- RBAC Notice Bar -->
    <section class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] px-7 py-5 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#beff50]">Pre-Retrieval RBAC Active · Staff Clearance</div>
            <p class="text-[13px] text-[#d2d2c8]">
                Other employees' salaries, HR approval queues, fuzzy simulator controls, and system audit logs are automatically restricted to Manager / HR Admin roles.
            </p>
        </div>
        <span class="px-3.5 py-1 rounded-full bg-[#30302a] text-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">
            Personal Scope Only
        </span>
    </section>
</div>
@endsection
