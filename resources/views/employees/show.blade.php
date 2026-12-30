@extends('layouts.app')

@section('title', $employee->full_name.' — Employee Profile — ALORA')
@section('eyebrow', 'HR RECORDS · EMPLOYEE PROFILE')
@section('heading', $employee->full_name)
@section('subheading', $employee->employee_code.' · '.$employee->position.' · '.$employee->department->name)

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('employees.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to Employees
        </a>
        @php
            $canEditEmployee = auth()->user()->isHrAdmin()
                || (auth()->user()->isManager() && in_array($employee->department->code, ['OPS', 'ENG'], true));
        @endphp
        @if($canEditEmployee)
            <div class="flex items-center gap-3">
                <a href="{{ route('employees.edit', $employee) }}"
                   class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap">
                    {{ auth()->user()->isHrAdmin() ? 'Edit Employee' : 'Edit Profile' }}
                </a>
                @if(auth()->user()->isHrAdmin())
                    <form method="POST" action="{{ route('employees.destroy', $employee) }}" onsubmit="return confirm('Delete employee {{ $employee->full_name }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium transition-colors cursor-pointer">
                            Delete
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <!-- Profile Summary Grid -->
    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Core Identity Card -->
        <section class="lg:col-span-7 rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#d2d2c8]">
                <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee Details</span>
                <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $employee->employment_status === 'active' ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#14140f] text-[#f5f5eb]' }}">
                    {{ $employee->employment_status }}
                </span>
            </div>

            <dl class="grid sm:grid-cols-2 gap-5 text-[14px]">
                <div class="rounded-[18px] bg-[#ffffff] p-4">
                    <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee Code</dt>
                    <dd class="text-[16px] font-medium tabular-nums text-[#14140f] mt-1">{{ $employee->employee_code }}</dd>
                </div>
                <div class="rounded-[18px] bg-[#ffffff] p-4">
                    <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Department</dt>
                    <dd class="text-[16px] font-medium text-[#14140f] mt-1">
                        <a href="{{ route('departments.show', $employee->department) }}" class="border-b border-[#14140f] hover:opacity-70">{{ $employee->department->name }}</a>
                    </dd>
                </div>
                <div class="rounded-[18px] bg-[#ffffff] p-4">
                    <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Email Address</dt>
                    <dd class="text-[15px] text-[#14140f] mt-1 break-all">{{ $employee->email }}</dd>
                </div>
                <div class="rounded-[18px] bg-[#ffffff] p-4">
                    <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Hire Date</dt>
                    <dd class="text-[15px] tabular-nums text-[#14140f] mt-1">{{ $employee->hired_at->format('d M Y') }}</dd>
                </div>
                <div class="rounded-[18px] bg-[#ffffff] p-4">
                    <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Annual Leave Balance</dt>
                    <dd class="text-[22px] font-medium tabular-nums text-[#14140f] mt-1">{{ $employee->annual_leave_balance }} days</dd>
                </div>
                <div class="rounded-[18px] bg-[#ffffff] p-4">
                    <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Medical Leave Balance</dt>
                    <dd class="text-[22px] font-medium tabular-nums text-[#14140f] mt-1">{{ $employee->medical_leave_balance }} days</dd>
                </div>
            </dl>
        </section>

        <!-- Compensation & Risk Panel -->
        <section class="lg:col-span-5 space-y-6">
            @if(auth()->user()->isHrAdmin())
                <div class="rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-7 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">Confidential Compensation</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em]">HR Admin</span>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <div class="text-[11px] uppercase tracking-[0.1em] text-[#b9b9b7]">Monthly Base Salary</div>
                            <div class="text-[36px] font-medium tracking-[-0.03em] tabular-nums text-[#beff50] leading-tight">
                                RM {{ number_format((float) $employee->base_salary_rm, 2) }}
                            </div>
                        </div>
                        <div class="pt-3 border-t border-[#6e6e64]/40 flex justify-between text-[14px]">
                            <span class="text-[#d2d2c8]">Monthly Allowance</span>
                            <span class="font-medium tabular-nums text-[#ffffff]">RM {{ number_format((float) $employee->allowance_rm, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-[14px]">
                            <span class="text-[#d2d2c8]">Gross Monthly (Base + Allow)</span>
                            <span class="font-medium tabular-nums text-[#ffffff]">RM {{ number_format($employee->monthlyWages(), 2) }}</span>
                        </div>
                        <div class="flex justify-between gap-4 text-[14px]">
                            <span class="text-[#d2d2c8]">Overtime Pay</span>
                            <span class="font-medium text-[#ffffff] text-right">{{ $employee->ot_eligible ? 'Eligible' : 'Not eligible (above RM '.number_format(\App\Models\Employee::OT_WAGE_LIMIT_RM).')' }}@if($employee->ot_exception_reason) · {{ $employee->ot_exception_reason }}@endif</span>
                        </div>
                    </div>
                </div>
            @else
                <div class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] p-7 sm:p-8 space-y-3">
                    <span class="px-3 py-1 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em]">RBAC Protected</span>
                    <h2 class="text-[20px] font-medium text-[#ffffff]">Compensation Hidden</h2>
                    <p class="text-[14px] text-[#b9b9b7] leading-[1.5]">
                        Individual RM salary and payroll draft figures require HR Admin clearance under ALORA Pre-Retrieval RBAC.
                    </p>
                </div>
            @endif

            <div class="rounded-[28px] {{ $lateCount >= 2 ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#14140f]' }} p-7 space-y-2">
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] opacity-75">Attendance Anomaly Indicator</div>
                <div class="text-[28px] font-medium tabular-nums">{{ $lateCount }} late incident(s)</div>
                <p class="text-[13px] opacity-85">
                    {{ $lateCount >= 2 ? 'Meets Tier 2 repeated-lateness threshold (>= 2 incidents) for Manager coaching draft.' : 'Below repeated-lateness anomaly threshold.' }}
                </p>
            </div>
        </section>
    </div>

    <!-- Recent Shifts & Attendance -->
    <div class="grid lg:grid-cols-2 gap-6">
        <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
            <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between">
                <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Recent Shifts</h2>
                <span class="text-[12px] tabular-nums text-[#14140f]">{{ $employee->shifts->count() }} shown</span>
            </div>
            <div class="divide-y divide-[#d2d2c8]">
                @forelse($employee->shifts as $shift)
                    <div class="px-6 py-3.5 flex items-center justify-between gap-3 text-[13px]">
                        <div>
                            <div class="font-medium tabular-nums text-[#14140f]">{{ $shift->shift_date->format('D, d M Y') }} · {{ ucfirst($shift->shift_type) }}</div>
                            <div class="text-[12px] text-[#6e6e64] tabular-nums">{{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }} ({{ $shift->break_minutes }}m break)</div>
                        </div>
                        <a href="{{ route('shifts.show', $shift) }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f] whitespace-nowrap">View</a>
                    </div>
                @empty
                    <div class="px-6 py-8 text-center text-[13px] text-[#6e6e64]">No shifts assigned yet.</div>
                @endforelse
            </div>
        </section>

        <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
            <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between">
                <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Recent Attendance Logs</h2>
                <span class="text-[12px] tabular-nums text-[#14140f]">{{ $employee->attendanceLogs->count() }} shown</span>
            </div>
            <div class="divide-y divide-[#d2d2c8]">
                @forelse($employee->attendanceLogs as $log)
                    <div class="px-6 py-3.5 flex items-center justify-between gap-3 text-[13px]">
                        <div>
                            <div class="font-medium tabular-nums text-[#14140f]">{{ $log->attendance_date->format('d M Y') }} · {{ ucfirst($log->status) }}</div>
                            <div class="text-[12px] text-[#6e6e64] tabular-nums">{{ substr($log->scheduled_in, 0, 5) }} &rarr; {{ $log->actual_in ? substr($log->actual_in, 0, 5) : '—' }} ({{ $log->late_minutes }}m late)</div>
                        </div>
                        <a href="{{ route('attendance.show', $log) }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f] whitespace-nowrap">View</a>
                    </div>
                @empty
                    <div class="px-6 py-8 text-center text-[13px] text-[#6e6e64]">No attendance logs recorded.</div>
                @endforelse
            </div>
        </section>
    </div>

    @if(auth()->user()->isHrAdmin() && $employee->payrollDrafts->isNotEmpty())
        <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
            <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between">
                <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Simulated Payroll Drafts (HR Admin Only)</h2>
                <span class="text-[12px] tabular-nums text-[#14140f]">{{ $employee->payrollDrafts->count() }} draft(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                    <thead class="bg-[#ffffff]">
                    <tr>
                        <th class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Period</th>
                        <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Base (RM)</th>
                        <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Allow + Encash</th>
                        <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">EPF (11%)</th>
                        <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">SOCSO (RM)</th>
                        <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Late Ded. (RM)</th>
                        <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Net Draft (RM)</th>
                        <th class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-[#d2d2c8]">
                    @foreach($employee->payrollDrafts as $draft)
                        @php $lateDed = (float) $draft->late_deduction_rm; @endphp
                        <tr>
                            <td class="px-4 py-3 font-medium tabular-nums">{{ $draft->pay_period }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">RM {{ number_format((float) $draft->base_salary_rm, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-[#14140f]">RM {{ number_format((float) $draft->allowance_rm + (float) $draft->leave_encashment_rm, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-[#6e6e64]">-RM {{ number_format((float) $draft->epf_deduction_rm, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-[#6e6e64]">-RM {{ number_format((float) $draft->socso_deduction_rm, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums {{ $lateDed > 0 ? 'font-medium text-[#14140f]' : 'text-[#6e6e64]' }}">
                                {{ $lateDed > 0 ? '-RM '.number_format($lateDed, 2) : 'RM 0.00' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium">RM {{ number_format((float) $draft->net_salary_rm, 2) }}</td>
                            <td class="px-4 py-3"><span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em]">{{ str_replace('_', ' ', $draft->status) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
