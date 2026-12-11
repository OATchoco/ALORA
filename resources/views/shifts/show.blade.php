@extends('layouts.app')

@section('title', 'Shift #'.$shift->id.' — ALORA')
@section('eyebrow', 'HR RECORDS · SHIFT DETAILS')
@section('heading', 'Shift #'.$shift->id.' · '.ucfirst($shift->shift_type))
@section('subheading', $shift->shift_date->format('l, d M Y').' · '.$shift->employee->full_name)

@section('content')
<div class="space-y-8 max-w-3xl">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('shifts.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to Shifts
        </a>
        @if(auth()->user()->isManager() || auth()->user()->isHrAdmin())
            <div class="flex items-center gap-3">
                <a href="{{ route('shifts.edit', $shift) }}"
                   class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium">
                    Edit Shift
                </a>
                <form method="POST" action="{{ route('shifts.destroy', $shift) }}" onsubmit="return confirm('Delete shift #{{ $shift->id }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium transition-colors cursor-pointer">
                        Delete
                    </button>
                </form>
            </div>
        @endif
    </div>

    <section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-6">
        <div class="flex flex-wrap items-center gap-2.5 pb-5 border-b border-[#d2d2c8]">
            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] {{ $shift->auto_generated ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#ffffff] text-[#14140f] border border-[#14140f]' }}">
                {{ $shift->auto_generated ? 'Tier 1 Autonomous Shift' : 'Manual Shift' }}
            </span>
            <span class="px-3.5 py-1 rounded-full bg-[#ffffff] border border-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">
                {{ $shift->status }}
            </span>
        </div>

        <dl class="grid sm:grid-cols-2 gap-4 text-[14px]">
            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Assigned Employee</dt>
                <dd class="text-[18px] font-medium text-[#14140f] mt-1">
                    @if(auth()->user()->isManager() || auth()->user()->isHrAdmin())
                        <a href="{{ route('employees.show', $shift->employee) }}" class="border-b border-[#14140f] hover:opacity-70">{{ $shift->employee->full_name }}</a>
                    @else
                        {{ $shift->employee->full_name }}
                    @endif
                </dd>
                <div class="text-[12px] text-[#6e6e64] mt-0.5">{{ $shift->employee->employee_code }} · {{ $shift->employee->position }}</div>
            </div>

            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Department</dt>
                <dd class="text-[18px] font-medium text-[#14140f] mt-1">{{ $shift->department->name }}</dd>
                <div class="text-[12px] text-[#6e6e64] mt-0.5">Code: {{ $shift->department->code }}</div>
            </div>

            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shift Date &amp; Hours</dt>
                <dd class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $shift->shift_date->format('D, d M Y') }}</dd>
                <div class="text-[14px] tabular-nums text-[#6e6e64] mt-0.5">{{ substr($shift->start_time, 0, 5) }} – {{ substr($shift->end_time, 0, 5) }} ({{ ucfirst($shift->shift_type) }})</div>
            </div>

            <div class="rounded-[18px] bg-[#ffffff] p-5">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Break &amp; Creator</dt>
                <dd class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $shift->break_minutes }} minutes break</dd>
                <div class="text-[12px] text-[#6e6e64] mt-0.5">Created by {{ $shift->createdBy->name ?? 'System' }}</div>
            </div>
        </dl>
    </section>
</div>
@endsection
