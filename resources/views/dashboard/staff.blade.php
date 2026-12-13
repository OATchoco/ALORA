@extends('layouts.app')

@section('title', 'My Dashboard — ALORA')
@section('eyebrow', 'EMPLOYEE SELF-SERVICE · PERSONAL PORTAL')
@section('heading', 'Welcome, '.auth()->user()->name)
@section('subheading', ($employee ? $employee->employee_code.' · '.$employee->position.' · '.$employee->department->name : auth()->user()->job_title).' — Personal leave, shifts, attendance, and month-to-date earned pay.')

@section('content')
<div class="space-y-10">
    <!-- Personal Earned Salary (Month-to-Date) Hero Card + 4 Personal KPIs -->
    <section aria-label="Personal month-to-date earnings" class="grid lg:grid-cols-12 gap-6 items-stretch">
        <!-- Electric Lime MTD Earned Pay Card -->
        <div class="lg:col-span-7 rounded-[28px] bg-[#beff50] p-7 sm:p-9 flex flex-col justify-between gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">My Earned Salary · {{ $earnings['period_label'] }}</div>
                    <div class="text-[13px] text-[#14140f]/80">Accrued as of {{ $earnings['as_of_date'] }} ({{ $earnings['worked_days'] }} of {{ $earnings['total_workdays'] }} working days)</div>
                </div>
                <span class="px-3.5 py-1 rounded-full bg-[#14140f] text-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">
                    Personal Only
                </span>
            </div>

            <div class="space-y-2">
                <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]/75">Estimated Net Earned to Date</div>
                <div class="text-[44px] sm:text-[54px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">
                    RM {{ number_format($earnings['earned_net'], 2) }}
                </div>
                <p class="text-[13px] text-[#14140f]/85">
                    Increases automatically by <strong class="font-medium tabular-nums">+RM {{ number_format($earnings['daily_gross_rate'], 2) }}</strong> (gross daily rate) for every additional working day completed this month.
                </p>
            </div>

            <!-- Month Progress Bar + Breakdown -->
            <div class="space-y-4 pt-4 border-t border-[#14140f]/20">
                <div class="space-y-1.5">
                    <div class="flex justify-between text-[12px] font-medium text-[#14140f]">
                        <span>Workdays Completed</span>
                        <span class="tabular-nums">{{ $earnings['worked_days'] }} / {{ $earnings['total_workdays'] }} days ({{ $earnings['progress_pct'] }}%)</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-[#ffffff]/80 overflow-hidden" aria-hidden="true">
                        <div class="h-full rounded-full bg-[#14140f]" style="width: {{ min(100, $earnings['progress_pct']) }}%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-[12px]">
                    <div class="rounded-[14px] bg-[#ffffff] p-3">
                        <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Earned Gross</div>
                        <div class="font-medium tabular-nums text-[#14140f] mt-0.5">RM {{ number_format($earnings['earned_gross'], 2) }}</div>
                    </div>
                    <div class="rounded-[14px] bg-[#ffffff] p-3">
                        <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Est. EPF (11%)</div>
                        <div class="font-medium tabular-nums text-[#14140f] mt-0.5">-RM {{ number_format($earnings['estimated_epf'], 2) }}</div>
                    </div>
                    <div class="rounded-[14px] bg-[#ffffff] p-3">
                        <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Est. SOCSO</div>
                        <div class="font-medium tabular-nums text-[#14140f] mt-0.5">-RM {{ number_format($earnings['estimated_socso'], 2) }}</div>
                    </div>
                    <div class="rounded-[14px] bg-[#ffffff] p-3">
                        <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Full Month Gross</div>
                        <div class="font-medium tabular-nums text-[#14140f] mt-0.5">RM {{ number_format($earnings['monthly_gross'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 2x2 Personal KPI Cards -->
        <div class="lg:col-span-5 grid grid-cols-2 gap-4">
            <div class="rounded-[28px] bg-[#f5f5eb] p-6 flex flex-col justify-between gap-4">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Annual Leave</div>
                <div>
                    <div class="text-[40px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">
                        {{ $employee->annual_leave_balance ?? 0 }}
                    </div>
                    <div class="text-[12px] text-[#6e6e64] mt-1.5">days remaining</div>
                </div>
            </div>

            <div class="rounded-[28px] bg-[#f5f5eb] p-6 flex flex-col justify-between gap-4">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Medical Leave</div>
                <div>
                    <div class="text-[40px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">
                        {{ $employee->medical_leave_balance ?? 0 }}
                    </div>
                    <div class="text-[12px] text-[#6e6e64] mt-1.5">MC days remaining</div>
                </div>
            </div>

            <div class="rounded-[28px] bg-[#f5f5eb] p-6 flex flex-col justify-between gap-4">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">My Shifts</div>
                <div>
                    <div class="text-[40px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">
                        {{ $myShifts->count() }}
                    </div>
                    <div class="text-[12px] text-[#6e6e64] mt-1.5">scheduled shifts</div>
                </div>
            </div>

            <div class="rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-6 flex flex-col justify-between gap-4">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">Punctuality</div>
                <div>
                    <div class="text-[40px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#beff50]">
                        {{ $onTimeCount }}
                    </div>
                    <div class="text-[12px] text-[#d2d2c8] mt-1.5">on-time · {{ $lateCount }} late</div>
                </div>
            </div>
        </div>
    </section>

    <!-- My Shifts & My Recent Attendance -->
    <section class="grid lg:grid-cols-2 gap-6">
        <!-- My Upcoming Shifts -->
        <div class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between gap-3">
                <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">My Assigned Shifts</h2>
                <a href="{{ route('shifts.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">View all &rarr;</a>
            </div>
            <div class="divide-y divide-[#d2d2c8] flex-1">
                @forelse($myShifts as $shift)
                    <div class="px-6 py-4 flex items-center justify-between gap-3 text-[13px]">
                        <div>
                            <div class="font-medium tabular-nums text-[#14140f]">
                                {{ $shift->shift_date->format('D, d M Y') }} · {{ ucfirst($shift->shift_type) }}
                            </div>
                            <div class="text-[12px] text-[#6e6e64] tabular-nums mt-0.5">
                                {{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }} · {{ $shift->break_minutes }}m break
                            </div>
                        </div>
                        <a href="{{ route('shifts.show', $shift) }}"
                           class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap transition-colors">
                            View
                        </a>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-[14px] text-[#6e6e64]">No upcoming shifts assigned yet.</div>
                @endforelse
            </div>
        </div>

        <!-- My Attendance History -->
        <div class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between gap-3">
                <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">My Recent Attendance</h2>
                <span class="text-[12px] text-[#6e6e64]">Personal clock-in logs</span>
            </div>
            <div class="divide-y divide-[#d2d2c8] flex-1">
                @forelse($myAttendance as $log)
                    <div class="px-6 py-4 flex items-center justify-between gap-3 text-[13px]">
                        <div>
                            <div class="font-medium tabular-nums text-[#14140f]">{{ $log->attendance_date->format('D, d M Y') }}</div>
                            <div class="text-[12px] text-[#6e6e64] tabular-nums mt-0.5">
                                In: {{ $log->actual_in ? substr($log->actual_in, 0, 5) : '—' }} · Out: {{ $log->actual_out ? substr($log->actual_out, 0, 5) : ($log->actual_in && in_array($log->status, ['present', 'late'], true) ? 'On Duty' : '—') }}
                                @if($log->remarks) · {{ $log->remarks }} @endif
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $log->status === 'present' ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#14140f] text-[#beff50]' }}">
                            {{ str_replace('_', ' ', $log->status) }}
                        </span>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-[14px] text-[#6e6e64]">No personal attendance logs recorded yet.</div>
                @endforelse
            </div>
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
