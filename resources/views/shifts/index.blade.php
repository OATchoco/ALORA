@extends('layouts.app')

@section('title', 'Weekly Shift Roster — ALORA')
@section('eyebrow', auth()->user()->isStaff() ? 'MY RECORDS · WEEKLY SHIFT BOARD' : 'HR RECORDS · WEEKLY SHIFT ROSTER BOARD')
@section('heading', 'Weekly Shift Roster')
@section('subheading', 'Visual weekly schedule board (Mon–Sun) for the shifts you may see, with daily scheduled hours and OFF blocks.')

@section('content')
@php
    $canManage = auth()->user()->isHrAdmin();
    $isThisWeek = $weekStart->toDateString() === $thisWeekStart;
    $isNextWeek = $weekStart->toDateString() === $nextWeekStart;
    $baseParams = array_filter([
        'department_id' => $filters['department_id'] ?? null,
        'shift_type' => $filters['shift_type'] ?? null,
    ]);
@endphp

<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Top Week Navigation + Department Filter + Schedule CTA -->
    <section aria-label="Roster week navigation and filters" class="rounded-[28px] bg-[#f5f5eb] p-6 sm:p-7 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-[#d2d2c8]">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $isThisWeek ? 'bg-[#beff50] text-[#14140f]' : ($isNextWeek ? 'bg-[#14140f] text-[#beff50]' : 'bg-[#ffffff] border border-[#d2d2c8] text-[#6e6e64]') }}">
                        {{ $weekStatus }}
                    </span>
                    <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">
                        {{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }}
                    </span>
                </div>
                <h2 class="text-[22px] font-medium tracking-[-0.02em] text-[#14140f]">
                    Mon {{ $weekStart->format('d M') }} to Sun {{ $weekEnd->format('d M Y') }}
                </h2>
            </div>

            <!-- Week Switcher Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('shifts.index', array_merge($baseParams, ['week' => $prevWeekStart])) }}"
                   class="px-3.5 py-2 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap transition-colors">
                    &larr; Prev
                </a>
                <a href="{{ route('shifts.index', array_merge($baseParams, ['week' => $thisWeekStart])) }}"
                   class="px-4 py-2 rounded-full text-[12px] font-medium whitespace-nowrap transition-colors {{ $isThisWeek ? 'bg-[#beff50] text-[#14140f] border border-[#14140f]' : 'bg-[#ffffff] hover:bg-[#beff50] text-[#14140f] border border-[#d2d2c8]' }}">
                    This Week <span class="tabular-nums opacity-75">({{ $thisWeekCount }})</span>
                </a>
                <a href="{{ route('shifts.index', array_merge($baseParams, ['week' => $nextWeekStart])) }}"
                   class="px-4 py-2 rounded-full text-[12px] font-medium whitespace-nowrap transition-colors {{ $isNextWeek ? 'bg-[#beff50] text-[#14140f] border border-[#14140f]' : 'bg-[#ffffff] hover:bg-[#beff50] text-[#14140f] border border-[#d2d2c8]' }}">
                    Next Week <span class="tabular-nums opacity-75">({{ $nextWeekCount }})</span>
                </a>
                <a href="{{ route('shifts.index', array_merge($baseParams, ['week' => $followingWeekStart])) }}"
                   class="px-3.5 py-2 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap transition-colors">
                    Next &rarr;
                </a>
            </div>
        </div>

        <!-- Filters + Legend + Schedule CTA -->
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form method="GET" action="{{ route('shifts.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                <div class="space-y-1">
                    <label for="shift-dept" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Department</label>
                    <select id="shift-dept" name="department_id" class="rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[13px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="shift-type" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shift Type</label>
                    <select id="shift-type" name="shift_type" class="rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[13px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                        <option value="">All Types</option>
                        @foreach(['morning', 'afternoon', 'night'] as $st)
                            <option value="{{ $st }}" @selected(($filters['shift_type'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-[28px] bg-[#14140f] text-[#ffffff] hover:bg-[#30302a] text-[13px] font-medium cursor-pointer">Apply</button>
                @if(!empty($filters['department_id']) || !empty($filters['shift_type']))
                    <a href="{{ route('shifts.index', ['week' => $weekStart->toDateString()]) }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Reset</a>
                @endif
            </form>

            <!-- Compact Visual Legend + Action CTA -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex flex-wrap items-center gap-2 text-[11px] text-[#6e6e64]">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#ffffff] border border-[#14140f]"></span> Morning</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#f5f5eb] border border-[#6e6e64]"></span> Afternoon</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#beff50] border border-[#14140f]"></span> Your Shift</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#14140f] border border-[#beff50]"></span> On Leave</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#30302a]"></span> OFF</span>
                </div>

                @if($canManage)
                    <a href="{{ route('shifts.create') }}"
                       class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium whitespace-nowrap transition-colors cursor-pointer">
                        + Schedule Shift
                    </a>
                    <form method="GET" action="{{ route('shifts.draft') }}" class="flex items-center gap-2">
                        <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                        <label for="draft-dept" class="sr-only">Department for the shift draft</label>
                        <select id="draft-dept" name="department_id" required class="rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[13px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" title="Copies the previous week. You see a preview before anything is saved." class="px-5 py-2.5 rounded-[28px] bg-[#14140f] hover:bg-[#30302a] text-[#ffffff] text-[13px] font-medium whitespace-nowrap cursor-pointer">Generate Shift Draft</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <!-- Domino's-Style Weekly Roster Matrix Board -->
    <section aria-label="Weekly shift schedule board" class="rounded-[28px] border border-[#14140f] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 bg-[#14140f] text-[#f5f5eb] flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#beff50]">ALORA ROSTER BOARD</span>
                <span class="text-[13px] text-[#d2d2c8]">{{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }}</span>
            </div>
            <div class="text-[12px] text-[#d2d2c8] tabular-nums">
                Weekly Scheduled Total: <strong class="font-medium text-[#beff50]">{{ number_format($weeklyGrandTotalHours, 1) }} hrs</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[980px] w-full border-collapse text-[12px]">
                <!-- 2-Row Matrix Header (DAY + DATE + HRS) -->
                <thead>
                <tr class="bg-[#30302a] text-[#ffffff]">
                    <th rowspan="2" class="border border-[#6e6e64]/50 px-3.5 py-2.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] w-[190px]">
                        Staff Name
                    </th>
                    <th rowspan="2" class="border border-[#6e6e64]/50 px-2.5 py-2.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] w-[96px]">
                        Pos
                    </th>
                    @foreach($weekDays as $day)
                        <th colspan="2" class="border border-[#6e6e64]/50 px-2 py-2 text-center text-[11px] font-medium uppercase tracking-[0.1em] {{ $day['is_today'] ? 'bg-[#beff50] text-[#14140f]' : '' }}">
                            {{ $day['day'] }}
                            @if($day['is_today'])
                                <span class="ml-1 text-[9px] font-medium">· TODAY</span>
                            @endif
                        </th>
                    @endforeach
                    <th rowspan="2" class="border border-[#6e6e64]/50 px-2.5 py-2.5 text-center text-[10px] font-medium uppercase tracking-[0.1em] w-[66px]">
                        Total
                    </th>
                </tr>
                <tr class="bg-[#f5f5eb] text-[#14140f]">
                    @foreach($weekDays as $day)
                        <th class="border border-[#d2d2c8] px-1.5 py-1.5 text-center text-[11px] font-medium tabular-nums {{ $day['is_today'] ? 'bg-[#beff50]/35' : '' }}">
                            {{ $day['short'] }}
                        </th>
                        <th class="border border-[#d2d2c8] px-1 py-1.5 text-center text-[9px] font-medium uppercase tracking-[0.06em] text-[#6e6e64] w-[36px] {{ $day['is_today'] ? 'bg-[#beff50]/35' : '' }}">
                            Hrs
                        </th>
                    @endforeach
                </tr>
                </thead>

                <tbody>
                @foreach($rosterDepartments as $dept)
                    <!-- Department Section Banner Row (like Domino's MANAGER / PTSL / RIDER) -->
                    <tr class="bg-[#d2d2c8]/55 text-[#14140f]">
                        <td colspan="2" class="border border-[#d2d2c8] px-3.5 py-2 text-[11px] font-medium uppercase tracking-[0.1em]">
                            {{ $dept->name }} <span class="text-[#6e6e64]">({{ $dept->code }})</span>
                        </td>
                        <td colspan="15" class="border border-[#d2d2c8] px-3 py-2 text-[11px] text-[#6e6e64]">
                            {{ $dept->employees->count() }} team member(s) · Click any scheduled cell to inspect shift details
                        </td>
                    </tr>

                    @forelse($dept->employees as $emp)
                        @php
                            $isMe = $currentEmployeeId && $emp->id === $currentEmployeeId;
                            $empWeekHours = $employeeHours[$emp->id] ?? 0.0;
                            $shortPos = collect(explode(' ', $emp->position))->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('');
                        @endphp
                        <tr class="{{ $isMe ? 'bg-[#beff50]/15' : 'bg-[#ffffff]' }} hover:bg-[#f5f5eb]/60 transition-colors">
                            <td class="border border-[#d2d2c8] px-3.5 py-2.5 font-medium text-[#14140f] whitespace-nowrap">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="truncate max-w-[135px]" title="{{ $emp->full_name }}">{{ $emp->full_name }}</span>
                                    @if($isMe)
                                        <span class="px-2 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[9px] font-medium uppercase tracking-[0.1em] shrink-0">You</span>
                                    @endif
                                </div>
                            </td>
                            <td class="border border-[#d2d2c8] px-2.5 py-2.5 text-[11px] text-[#6e6e64] whitespace-nowrap" title="{{ $emp->position }}">
                                {{ \Illuminate\Support\Str::limit($emp->position, 14) }}
                            </td>

                            @foreach($weekDays as $day)
                                @php
                                    $cell = $shiftGrid[$emp->id][$day['date']] ?? null;
                                    $leaveLog = $leaveGrid[$emp->id][$day['date']] ?? null;
                                @endphp
                                @if($cell)
                                    @php
                                        $s = $cell['shift'];
                                        $cellBg = $isMe
                                            ? 'bg-[#beff50] text-[#14140f]'
                                            : ($s->shift_type === 'afternoon'
                                                ? 'bg-[#f5f5eb] text-[#14140f]'
                                                : ($s->shift_type === 'night'
                                                    ? 'bg-[#d2d2c8]/50 text-[#14140f]'
                                                    : 'bg-[#ffffff] text-[#14140f]'));
                                    @endphp
                                    <td class="border border-[#d2d2c8] p-0 text-center {{ $cellBg }}">
                                        <a href="{{ route('shifts.show', $s) }}"
                                           title="{{ $emp->full_name }} · {{ ucfirst($s->shift_type) }} ({{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}, {{ $s->break_minutes }}m break)"
                                           class="block px-1.5 py-2.5 font-medium tabular-nums hover:bg-[#beff50] transition-colors whitespace-nowrap">
                                            {{ $cell['label'] }}
                                            @if($s->auto_generated)
                                                <span class="inline-block w-1.5 h-1.5 rounded-full bg-[#14140f] ml-0.5 align-middle" title="Tier 1 Auto-Generated"></span>
                                            @endif
                                        </a>
                                    </td>
                                    <td class="border border-[#d2d2c8] px-1 py-2.5 text-center tabular-nums font-medium text-[#14140f] {{ $isMe ? 'bg-[#beff50]/75' : 'bg-[#f5f5eb]/60' }}">
                                        {{ rtrim(rtrim(number_format($cell['hours'], 1), '0'), '.') }}
                                    </td>
                                @elseif($leaveLog)
                                    @php
                                        $leaveShort = match (true) { str_contains(strtolower((string) $leaveLog->remarks), 'medical') => 'MC', str_contains(strtolower((string) $leaveLog->remarks), 'unpaid') => 'UL', default => 'AL' };
                                    @endphp
                                    <td colspan="2" class="border border-[#14140f] bg-[#14140f] text-center py-2 px-1" title="{{ $emp->full_name }} · {{ $leaveLog->remarks ?: 'On Leave' }}">
                                        @if($canManage)
                                            <a href="{{ route('attendance.show', $leaveLog) }}" class="inline-flex items-center justify-center gap-1 text-[10px] font-medium uppercase tracking-[0.1em] text-[#beff50] hover:underline whitespace-nowrap">
                                                <span>LEAVE</span>
                                                <span class="px-1.5 py-0.5 rounded-full bg-[#30302a] text-[8px] text-[#f5f5eb]">{{ $leaveShort }}</span>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center justify-center gap-1 text-[10px] font-medium uppercase tracking-[0.1em] text-[#beff50] whitespace-nowrap">
                                                <span>LEAVE</span>
                                                <span class="px-1.5 py-0.5 rounded-full bg-[#30302a] text-[8px] text-[#f5f5eb]">{{ $leaveShort }}</span>
                                            </span>
                                        @endif
                                    </td>
                                @else
                                    <!-- Solid Dark OFF Block (Domino's Style) -->
                                    <td colspan="2" class="border border-[#6e6e64]/40 bg-[#30302a] text-center text-[9px] font-medium uppercase tracking-[0.12em] text-[#919183] select-none py-2.5">
                                        OFF
                                    </td>
                                @endif
                            @endforeach

                            <td class="border border-[#d2d2c8] px-2 py-2.5 text-center tabular-nums font-medium text-[#14140f] bg-[#f5f5eb]">
                                {{ $empWeekHours > 0 ? rtrim(rtrim(number_format($empWeekHours, 1), '0'), '.').'h' : '0h' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="17" class="border border-[#d2d2c8] px-4 py-3 text-center text-[#6e6e64]">No employees in {{ $dept->name }}.</td>
                        </tr>
                    @endforelse
                @endforeach
                </tbody>

                <!-- Bottom Scheduled Total Hours Row (like Domino's SCHEDULED TOTAL) -->
                <tfoot>
                <tr class="bg-[#14140f] text-[#ffffff]">
                    <td colspan="2" class="border border-[#6e6e64]/50 px-3.5 py-3 text-[11px] font-medium uppercase tracking-[0.1em] text-[#beff50]">
                        Scheduled Total (Hrs)
                    </td>
                    @foreach($weekDays as $day)
                        @php $tot = $dailyTotalHours[$day['date']] ?? 0.0; @endphp
                        <td colspan="2" class="border border-[#6e6e64]/50 px-2 py-3 text-center tabular-nums text-[14px] font-medium {{ $tot > 0 ? 'text-[#beff50]' : 'text-[#919183]' }}">
                            {{ rtrim(rtrim(number_format($tot, 1), '0'), '.') }}h
                            <span class="block text-[9px] uppercase tracking-[0.08em] text-[#d2d2c8] font-normal">
                                {{ $dailyHeadcount[$day['date']] ?? 0 }} staff
                            </span>
                        </td>
                    @endforeach
                    <td class="border border-[#6e6e64]/50 px-2 py-3 text-center tabular-nums text-[14px] font-medium text-[#beff50]">
                        {{ rtrim(rtrim(number_format($weeklyGrandTotalHours, 1), '0'), '.') }}h
                    </td>
                </tr>
                </tfoot>
            </table>
        </div>
    </section>

    @if($weeklyGrandTotalHours == 0)
        <div class="rounded-[28px] bg-[#f5f5eb] p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-[15px] font-medium text-[#14140f]">No shifts generated for this week yet.</div>
                <p class="text-[13px] text-[#6e6e64]">
                    @if($canManage)
                        Go to Agent Chat and click <strong>"Schedule next week's shifts for Operations"</strong> (Tier 1 Auto) or add shifts manually.
                    @else
                        Ask your Operations Manager or HR Admin to generate shifts for this week.
                    @endif
                </p>
            </div>
            @if($canManage)
                <a href="{{ route('chat.index') }}" class="px-5 py-2.5 rounded-[28px] bg-[#beff50] text-[#14140f] text-[13px] font-medium whitespace-nowrap">
                    Auto-Generate in Agent Chat &rarr;
                </a>
            @endif
        </div>
    @endif

    <!-- Manager & HR Admin CRUD Management Table -->
    @if($canManage)
        <section aria-label="Shift CRUD management table" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shift Records (CRUD Management)</span>
                </div>
                <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $shifts->total() }} total shift record(s)</span>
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
                            <td class="px-4 py-3.5 font-medium tabular-nums text-[#14140f] whitespace-nowrap">{{ $shift->shift_date->format('D, d M Y') }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-medium text-[#14140f]">{{ $shift->employee->full_name }}</div>
                                <div class="text-[12px] text-[#6e6e64]">{{ $shift->employee->employee_code }} · {{ $shift->department->name }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-[#14140f]">
                                <span class="font-medium">{{ ucfirst($shift->shift_type) }}</span> · {{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums text-[#6e6e64] whitespace-nowrap">{{ $shift->break_minutes }} min</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $shift->auto_generated ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#6e6e64]' }}">
                                    {{ $shift->auto_generated ? 'Tier 1 Auto' : 'Manual' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] bg-[#f5f5eb] text-[#14140f]">{{ $shift->status }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-3">
                                <a href="{{ route('shifts.show', $shift) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                                <a href="{{ route('shifts.edit', $shift) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                                <form method="POST" action="{{ route('shifts.destroy', $shift) }}" onsubmit="return confirm('Delete shift #{{ $shift->id }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">Delete</button>
                                </form>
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
    @endif
</div>
@endsection
