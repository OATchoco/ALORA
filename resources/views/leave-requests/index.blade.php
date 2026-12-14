@extends('layouts.app')

@section('title', 'Leave Requests — ALORA')
@section('eyebrow', auth()->user()->isStaff() ? 'MY RECORDS · LEAVE APPLICATIONS' : 'HR WORKFLOW · LEAVE APPROVALS')
@section('heading', auth()->user()->isStaff() ? 'My Leave Applications' : 'Staff Leave Applications')
@section('subheading', 'Closed-loop leave workflow: Chatbot application → AI Attendance Anomaly & Coverage Brief → Formal Email to HR → Live Notification → Approve/Decline & Shift Auto-Rebalance.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Filter & Apply CTA -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('leave-requests.index') }}" class="flex flex-wrap items-center gap-2">
            @foreach(['' => 'All', 'pending_review' => 'Pending Review', 'approved' => 'Approved', 'rejected' => 'Declined'] as $val => $lbl)
                <a href="{{ route('leave-requests.index', $val ? ['status' => $val] : []) }}"
                   class="px-4 py-2 rounded-full text-[12px] font-medium transition-colors {{ ($filters['status'] ?? '') === $val ? 'bg-[#beff50] text-[#14140f] border border-[#14140f]' : 'bg-[#f5f5eb] text-[#6e6e64] border border-[#d2d2c8] hover:text-[#14140f]' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </form>

        <a href="{{ route('chat.index') }}"
           class="px-6 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap">
            + Apply Leave via Chatbot
        </a>
    </div>

    <!-- Leave Requests Table -->
    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex items-center justify-between">
            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Leave Request Ledger</span>
            <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $leaveRequests->total() }} request(s)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">ID &amp; Date</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Applicant</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Type &amp; Reason</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">AI Anomaly Check</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Fuzzy Risk</th>
                    <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</th>
                    <th class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                @forelse($leaveRequests as $lr)
                    @php
                        $a = $lr->ai_assessment ?? [];
                        $anom = $a['anomaly_level'] ?? 'CLEAN';
                        $stPill = match($lr->status) {
                            'approved' => 'bg-[#beff50] text-[#14140f]',
                            'rejected' => 'bg-[#14140f] text-[#f5f5eb]',
                            default => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
                        };
                    @endphp
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium tabular-nums text-[#14140f]">#LR-{{ $lr->id }}</div>
                            <div class="text-[12px] text-[#6e6e64] tabular-nums">{{ $lr->leave_date->format('D, d M Y') }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $lr->employee->full_name }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $lr->employee->employee_code }} · {{ $lr->employee->department->name }}</div>
                        </td>
                        <td class="px-4 py-4 max-w-xs">
                            <div class="font-medium text-[#14140f]">{{ ucfirst($lr->leave_type) }} Leave</div>
                            <div class="text-[12px] text-[#6e6e64] truncate">{{ $lr->reason }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.08em] {{ $anom === 'HIGH' ? 'bg-[#14140f] text-[#beff50]' : 'bg-[#f5f5eb] text-[#14140f]' }}">
                                {{ $anom }} · {{ $a['late_count'] ?? 0 }} late
                            </span>
                        </td>
                        <td class="px-4 py-4 tabular-nums font-medium text-[#14140f] whitespace-nowrap">
                            {{ number_format((float) $lr->risk_score, 1) }}/100
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $stPill }}">
                                {{ str_replace('_', ' ', $lr->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('leave-requests.show', $lr) }}"
                               class="px-3.5 py-1.5 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">
                                View &amp; Review
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-[#6e6e64]">
                            No leave applications yet. Go to <strong>Agent Chat</strong> and submit a leave request to test the full workflow!
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($leaveRequests->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">{{ $leaveRequests->links() }}</div>
        @endif
    </section>
</div>
@endsection
