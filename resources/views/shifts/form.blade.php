@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Shift' : 'Schedule Shift').' — ALORA')
@section('eyebrow', 'HR RECORDS · SHIFT ROSTER CRUD')
@section('heading', $isEdit ? 'Edit Shift #'.$shift->id : 'Schedule Manual Shift')
@section('subheading', 'Assign employee working hours and statutory break duration.')

@section('content')
<div class="space-y-8 max-w-2xl">
    @include('partials.crud-nav')

    <form method="POST" action="{{ $isEdit ? route('shifts.update', $shift) : route('shifts.store') }}"
          class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-5">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label for="employee_id" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Employee</label>
                <select id="employee_id" name="employee_id" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('employee_id', $shift->employee_id) == $emp->id)>{{ $emp->employee_code }} — {{ $emp->full_name }} ({{ $emp->department->name }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="shift_date" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Shift Date</label>
                <input id="shift_date" name="shift_date" type="date" value="{{ old('shift_date', optional($shift->shift_date)->toDateString() ?? $shift->shift_date) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>

            <div>
                <label for="shift_type" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Shift Type</label>
                <select id="shift_type" name="shift_type" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach(['morning', 'afternoon', 'night'] as $st)
                        <option value="{{ $st }}" @selected(old('shift_type', $shift->shift_type) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="start_time" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Start Time (HH:MM)</label>
                <input id="start_time" name="start_time" type="time" value="{{ old('start_time', substr((string) $shift->start_time, 0, 5)) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>

            <div>
                <label for="end_time" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">End Time (HH:MM)</label>
                <input id="end_time" name="end_time" type="time" value="{{ old('end_time', substr((string) $shift->end_time, 0, 5)) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>

            <div>
                <label for="break_minutes" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Break Duration (Minutes)</label>
                <input id="break_minutes" name="break_minutes" type="number" min="0" max="120" value="{{ old('break_minutes', $shift->break_minutes) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] tabular-nums focus:border-[#14140f] focus:outline-none">
            </div>

            <div>
                <label for="status" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Status</label>
                <select id="status" name="status" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach(['scheduled', 'swapped', 'completed', 'cancelled'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $shift->status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <input type="hidden" name="is_rest_day" value="0">
                <label class="flex items-center gap-2.5 text-[14px] cursor-pointer">
                    <input type="checkbox" name="is_rest_day" value="1" @checked(old('is_rest_day', $shift->is_rest_day)) class="w-4 h-4">
                    Rest day (no work scheduled)
                </label>
            </div>
        </div>

        <div class="pt-4 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">
                {{ $isEdit ? 'Save Shift Changes' : 'Create Shift' }}
            </button>
            <a href="{{ route('shifts.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Cancel</a>
        </div>
    </form>
</div>
@endsection
