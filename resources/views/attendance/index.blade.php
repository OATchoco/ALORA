@extends('layouts.app')

@section('title', 'Attendance Logs — ALORA')
@section('eyebrow', 'HR RECORDS · ATTENDANCE & ANOMALY CRUD')
@section('heading', 'Attendance Logs')
@section('subheading', auth()->user()->isHrAdmin()
    ? 'Live clock-in/out records across all departments. HR Admin has full integrity override access; repeated lateness feeds Tier 2 Anomaly Detection.'
    : 'Clock-in and clock-out records of your team. Only HR Admin can add or change them.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Real-Time Auto Clock-In / Clock-Out Live Status Strip -->
    @if(auth()->user()->isHrAdmin() && !empty($liveSummary))
        <section aria-label="Real-time attendance auto-sync status" class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] p-6 sm:p-7 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em]">
                            Live Auto Clock-In / Out
                        </span>
                        <span class="text-[12px] text-[#d2d2c8] tabular-nums">{{ $liveSummary['myt_now'] }}</span>
                    </div>
                    <p class="text-[13px] text-[#d2d2c8]">
                        Automatically clocks scheduled staff in/out around shift times each day with realistic daily variation (at most 1 late staff per department per day).
                    </p>
                </div>
                <form method="POST" action="{{ route('attendance.sync') }}">
                    @csrf
                    <button type="submit"
                            class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium whitespace-nowrap transition-colors cursor-pointer">
                        Sync Now
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="rounded-[18px] bg-[#30302a] px-4 py-3">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#b9b9b7]">Shifts Today</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#ffffff] mt-0.5">{{ $liveSummary['scheduled_today'] }}</div>
                </div>
                <div class="rounded-[18px] bg-[#30302a] px-4 py-3">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#b9b9b7]">On Duty Now</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#beff50] mt-0.5">{{ $liveSummary['on_duty'] }}</div>
                </div>
                <div class="rounded-[18px] bg-[#30302a] px-4 py-3">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#b9b9b7]">Clocked Out</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#ffffff] mt-0.5">{{ $liveSummary['completed'] }}</div>
                </div>
                <div class="rounded-[18px] bg-[#30302a] px-4 py-3">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#b9b9b7]">Upcoming Today</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#ffffff] mt-0.5">
                        {{ $liveSummary['upcoming'] }}
                        @if($liveSummary['next_shift_window'])
                            <span class="text-[11px] font-normal text-[#b9b9b7]">({{ $liveSummary['next_shift_window'] }})</span>
                        @endif
                    </div>
                </div>
                <div class="rounded-[18px] bg-[#30302a] px-4 py-3">
                    <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#b9b9b7]">Late Today</div>
                    <div class="text-[22px] font-medium tabular-nums text-[#beff50] mt-0.5">{{ $liveSummary['late_today'] }}</div>
                </div>
            </div>
        </section>
    @endif

    <!-- Filter & Create Toolbar -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('attendance.index') }}" class="flex-1 min-w-[280px] rounded-[28px] bg-[#f5f5eb] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6 space-y-1">
                <label for="att-emp" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee</label>
                <select id="att-emp" name="employee_id" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(($filters['employee_id'] ?? '') == $emp->id)>{{ $emp->employee_code }} — {{ $emp->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="att-status" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</label>
                <select id="att-status" name="status" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All</option>
                    @foreach(['present', 'late', 'absent', 'on_leave'] as $st)
                        <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium px-4 py-2 cursor-pointer">Filter</button>
                <a href="{{ route('attendance.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">Reset</a>
            </div>
        </form>

        @if(auth()->user()->isHrAdmin())
        <a href="{{ route('attendance.create') }}"
           class="px-6 py-3.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 cursor-pointer">
            + Log Attendance
        </a>
        @endif
    </div>

    @if(auth()->user()->isHrAdmin())
        <form method="POST" action="{{ route('attendance.check') }}" onsubmit="return confirm('Check attendance for the chosen team and dates? Anything found waits for your review.');" class="rounded-[28px] bg-[#f5f5eb] p-5 flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="check-dept" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1">Department</label>
                <select id="check-dept" name="department_id" required class="rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            @foreach(['from' => $checkFrom, 'to' => today()->toDateString()] as $field => $default)
                <div>
                    <label for="check-{{ $field }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1">{{ ucfirst($field) }}</label>
                    <input id="check-{{ $field }}" name="{{ $field }}" type="date" required value="{{ old($field, $default) }}" max="{{ today()->toDateString() }}" class="rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @error($field) <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <button type="submit" class="px-5 py-2.5 rounded-[28px] bg-[#14140f] hover:bg-[#30302a] text-[#ffffff] text-[13px] font-medium whitespace-nowrap cursor-pointer">Check Attendance Anomaly</button>
        </form>
    @endif

    <!-- Attendance Table -->
    <section aria-label="Attendance logs list" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex items-center justify-between">
            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Clock-In Records</span>
            <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $logs->total() }} record(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Date</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shift · Clock In / Out</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Late (Min)</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Remarks</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                @forelse($logs as $log)
                    @php
                        $stPill = match($log->status) {
                            'late', 'absent' => 'bg-[#14140f] text-[#beff50]',
                            'on_leave' => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
                            default => 'bg-[#beff50] text-[#14140f]',
                        };
                    @endphp
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 font-medium tabular-nums text-[#14140f] whitespace-nowrap">{{ $log->attendance_date->format('d M Y') }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $log->employee->full_name }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $log->employee->employee_code }} · {{ $log->employee->department->name }}</div>
                        </td>
                        <td class="px-4 py-4 tabular-nums text-[#14140f] whitespace-nowrap">
                            <div class="font-medium">
                                In {{ $log->actual_in ? substr($log->actual_in, 0, 5) : '—' }}
                                &rarr;
                                @if($log->actual_out)
                                    Out {{ substr($log->actual_out, 0, 5) }}
                                @elseif($log->actual_in && in_array($log->status, ['present', 'late'], true))
                                    <span class="px-2 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.08em]">On Duty</span>
                                @else
                                    Out —
                                @endif
                            </div>
                            <div class="text-[11px] text-[#6e6e64]">Sched. {{ substr($log->scheduled_in, 0, 5) }}</div>
                        </td>
                        <td class="px-4 py-4 tabular-nums font-medium text-[#14140f] whitespace-nowrap">
                            {{ $log->late_minutes > 0 ? $log->late_minutes.' min' : '0' }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $stPill }}">
                                {{ str_replace('_', ' ', $log->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-[#6e6e64] max-w-xs truncate">{{ $log->remarks ?: '—' }}</td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('attendance.show', $log) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                            @if(auth()->user()->isHrAdmin())
                                <a href="{{ route('attendance.edit', $log) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                                <form method="POST" action="{{ route('attendance.destroy', $log) }}" onsubmit="return confirm('Delete attendance record #{{ $log->id }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-[#6e6e64]">No attendance records found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">{{ $logs->links() }}</div>
        @endif
    </section>
</div>
@endsection
