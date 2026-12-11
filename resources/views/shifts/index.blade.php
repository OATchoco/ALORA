@extends('layouts.app')

@section('title', 'Shift Roster — ALORA')
@section('eyebrow', 'HR RECORDS · TIER 1 SHIFT ROSTER CRUD')
@section('heading', 'Weekly Shift & Break Roster')
@section('subheading', 'Inspect both Tier 1 auto-generated schedules and manually created shifts. Manager and HR Admin can create, edit, or remove shifts.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Filter & Create Toolbar -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('shifts.index') }}" class="flex-1 min-w-[280px] rounded-[28px] bg-[#f5f5eb] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4 space-y-1">
                <label for="shift-dept" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Department</label>
                <select id="shift-dept" name="department_id" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="shift-type" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shift Type</label>
                <select id="shift-type" name="shift_type" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All Types</option>
                    @foreach(['morning', 'afternoon', 'night'] as $st)
                        <option value="{{ $st }}" @selected(($filters['shift_type'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="shift-date" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Date</label>
                <input id="shift-date" type="date" name="shift_date" value="{{ $filters['shift_date'] ?? '' }}"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium px-4 py-2 cursor-pointer">Filter</button>
                <a href="{{ route('shifts.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">Reset</a>
            </div>
        </form>

        @if(auth()->user()->isManager() || auth()->user()->isHrAdmin())
            <a href="{{ route('shifts.create') }}"
               class="px-6 py-3.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 cursor-pointer">
                + Schedule Shift
            </a>
        @endif
    </div>

    <!-- Shifts Table -->
    <section aria-label="Shift roster table" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex items-center justify-between">
            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Scheduled Shifts</span>
            <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $shifts->total() }} shift(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Date</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shift &amp; Hours</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Break</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Origin</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                @forelse($shifts as $shift)
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 font-medium tabular-nums text-[#14140f] whitespace-nowrap">{{ $shift->shift_date->format('D, d M Y') }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $shift->employee->full_name }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $shift->employee->employee_code }} · {{ $shift->department->name }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap tabular-nums text-[#14140f]">
                            <span class="font-medium">{{ ucfirst($shift->shift_type) }}</span> · {{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }}
                        </td>
                        <td class="px-4 py-4 tabular-nums text-[#6e6e64] whitespace-nowrap">{{ $shift->break_minutes }} min</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $shift->auto_generated ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#6e6e64]' }}">
                                {{ $shift->auto_generated ? 'Tier 1 Auto' : 'Manual' }}
                            </span>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] bg-[#f5f5eb] text-[#14140f]">{{ $shift->status }}</span>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('shifts.show', $shift) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                            @if(auth()->user()->isManager() || auth()->user()->isHrAdmin())
                                <a href="{{ route('shifts.edit', $shift) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                                <form method="POST" action="{{ route('shifts.destroy', $shift) }}" onsubmit="return confirm('Delete shift #{{ $shift->id }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-[#6e6e64]">No shifts found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($shifts->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">{{ $shifts->links() }}</div>
        @endif
    </section>
</div>
@endsection
