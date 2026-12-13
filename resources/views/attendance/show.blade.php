@extends('layouts.app')

@section('title', 'Attendance #'.$attendance->id.' — ALORA')
@section('eyebrow', 'HR RECORDS · ATTENDANCE RECORD')
@section('heading', 'Attendance #'.$attendance->id.' · '.$attendance->employee->full_name)
@section('subheading', $attendance->attendance_date->format('l, d M Y').' · '.$attendance->employee->department->name)

@section('content')
@php
    $stPill = match($attendance->status) {
        'late', 'absent' => 'bg-[#14140f] text-[#beff50]',
        'on_leave' => 'bg-[#ffffff] text-[#14140f] border border-[#14140f]',
        default => 'bg-[#beff50] text-[#14140f]',
    };
@endphp

<div class="space-y-8 max-w-3xl">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('attendance.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to Attendance Logs
        </a>
        @if(auth()->user()->isHrAdmin())
            <div class="flex items-center gap-3">
                <a href="{{ route('attendance.edit', $attendance) }}"
                   class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium">
                    Edit Record
                </a>
                <form method="POST" action="{{ route('attendance.destroy', $attendance) }}" onsubmit="return confirm('Delete attendance record #{{ $attendance->id }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium transition-colors cursor-pointer">
                        Delete
                    </button>
                </form>
            </div>
        @else
            <span class="px-4 py-1.5 rounded-full bg-[#14140f] text-[#beff50] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">
                Time Record Locked · HR Admin Only
            </span>
        @endif
    </div>

    <section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-[#d2d2c8]">
            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] {{ $stPill }}">
                {{ str_replace('_', ' ', $attendance->status) }}
            </span>
            <span class="text-[12px] text-[#6e6e64]">Employee total late incidents: <strong class="font-medium text-[#14140f]">{{ $employeeLateCount }}</strong></span>
        </div>

        <dl class="grid sm:grid-cols-2 gap-4 text-[14px]">
            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee</dt>
                <dd class="text-[18px] font-medium text-[#14140f] mt-1">
                    <a href="{{ route('employees.show', $attendance->employee) }}" class="border-b border-[#14140f] hover:opacity-70">{{ $attendance->employee->full_name }}</a>
                </dd>
                <div class="text-[12px] text-[#6e6e64] mt-0.5">{{ $attendance->employee->employee_code }} · {{ $attendance->employee->department->name }}</div>
            </div>

            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Date</dt>
                <dd class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $attendance->attendance_date->format('D, d M Y') }}</dd>
            </div>

            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Clock-In / Clock-Out</dt>
                <dd class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">
                    {{ substr($attendance->scheduled_in, 0, 5) }} &rarr; {{ $attendance->actual_in ? substr($attendance->actual_in, 0, 5) : '—' }}
                </dd>
                <div class="text-[12px] text-[#6e6e64] mt-0.5">Actual Out: {{ $attendance->actual_out ? substr($attendance->actual_out, 0, 5) : '—' }}</div>
            </div>

            <div class="rounded-[18px] {{ $attendance->late_minutes > 0 ? 'bg-[#30302a] text-[#f5f5eb]' : 'bg-[#ffffff] text-[#14140f]' }} p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] {{ $attendance->late_minutes > 0 ? 'text-[#d2d2c8]' : 'text-[#6e6e64]' }}">Calculated Lateness</dt>
                <dd class="text-[24px] font-medium tabular-nums {{ $attendance->late_minutes > 0 ? 'text-[#beff50]' : 'text-[#14140f]' }} mt-1">
                    {{ $attendance->late_minutes }} min
                </dd>
            </div>

            <div class="sm:col-span-2 rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Remarks</dt>
                <dd class="text-[15px] text-[#14140f] mt-1">{{ $attendance->remarks ?: 'No remarks recorded.' }}</dd>
            </div>
        </dl>
    </section>
</div>
@endsection
