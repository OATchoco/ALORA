@extends('layouts.app')

@section('title', ($staffRequest->exists ? 'Edit Request' : 'New Request').' — ALORA')
@section('eyebrow', 'WORKFLOW · STAFF REQUESTS')
@section('heading', $staffRequest->exists ? 'Edit '.$staffRequest->reference() : 'New Request')
@section('subheading', 'Choose the type, fill in the details and submit. You can edit or cancel until it has been reviewed.')

@section('content')
@php
    $type = old('request_type', $staffRequest->request_type);
    $type = $staffRequest->exists ? $staffRequest->request_type : $type;
    $label = 'block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5';
    $input = 'w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none';
    $shiftText = fn ($shift) => $shift->shift_date->format('D, d M Y').' · '.substr($shift->start_time, 0, 5).'–'.substr($shift->end_time, 0, 5);
@endphp
<div class="space-y-8 max-w-2xl">
    @include('partials.crud-nav')

    @if(! $employee)
        <p class="rounded-[18px] bg-[#f5f5eb] p-6 text-[14px]">Your account is not linked to an employee profile. Please contact HR Admin.</p>
    @else
    <form method="POST" action="{{ $staffRequest->exists ? route('requests.update', $staffRequest) : route('requests.store') }}" class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-5">
        @csrf
        @if($staffRequest->exists) @method('PUT') @endif

        <div>
            <label for="request_type" class="{{ $label }}">Request Type</label>
            <select id="request_type" name="request_type" class="{{ $input }}" @disabled($staffRequest->exists)>
                @foreach(['leave' => 'Leave', 'shift_swap' => 'Shift swap', 'overtime_claim' => 'Overtime claim'] as $value => $text)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $text }}</option>
                @endforeach
            </select>
        </div>

        <fieldset data-type="leave" class="space-y-5" @disabled($type !== 'leave') @if($type !== 'leave') hidden @endif>
            <p class="text-[13px] text-[#6e6e64]">Annual leave left: <strong class="font-medium text-[#14140f]">{{ $employee->annual_leave_balance }}</strong> · Sick leave left: <strong class="font-medium text-[#14140f]">{{ $employee->medical_leave_balance }}</strong></p>
            <div>
                <label for="leave_category" class="{{ $label }}">Leave Category</label>
                <select id="leave_category" name="leave_category" class="{{ $input }}">
                    @foreach(['annual' => 'Annual', 'sick' => 'Sick (MC)', 'unpaid' => 'Unpaid'] as $value => $text)
                        <option value="{{ $value }}" @selected(old('leave_category', $staffRequest->leave_category) === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid sm:grid-cols-2 gap-5">
                <div><label for="start_date" class="{{ $label }}">First Day</label><input id="start_date" type="date" name="start_date" required value="{{ old('start_date', $staffRequest->start_date?->toDateString()) }}" class="{{ $input }}"></div>
                <div><label for="end_date" class="{{ $label }}">Last Day</label><input id="end_date" type="date" name="end_date" required value="{{ old('end_date', $staffRequest->end_date?->toDateString()) }}" class="{{ $input }}"></div>
            </div>
        </fieldset>

        <fieldset data-type="shift_swap" class="space-y-5" @disabled($type !== 'shift_swap') @if($type !== 'shift_swap') hidden @endif>
            @if($ownShifts->isEmpty() || $colleagueShifts->isEmpty())
                <p class="text-[13px] text-[#6e6e64]">There are no upcoming shifts to swap yet. Ask your Manager to publish the roster first.</p>
            @endif
            <div>
                <label for="target_shift_id" class="{{ $label }}">Your Shift</label>
                <select id="target_shift_id" name="target_shift_id" required class="{{ $input }}">
                    @foreach($ownShifts as $shift)
                        <option value="{{ $shift->id }}" @selected(old('target_shift_id', $staffRequest->target_shift_id) == $shift->id)>{{ $shiftText($shift) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="swap_with_shift_id" class="{{ $label }}">Colleague's Shift</label>
                <select id="swap_with_shift_id" name="swap_with_shift_id" required class="{{ $input }}">
                    @foreach($colleagueShifts as $shift)
                        <option value="{{ $shift->id }}" @selected(old('swap_with_shift_id', $staffRequest->swap_with_shift_id) == $shift->id)>{{ $shift->employee->full_name }} · {{ $shiftText($shift) }}</option>
                    @endforeach
                </select>
            </div>
        </fieldset>

        <fieldset data-type="overtime_claim" class="space-y-5" @disabled($type !== 'overtime_claim') @if($type !== 'overtime_claim') hidden @endif>
            @if(! $employee->ot_eligible)
                <p class="text-[13px] font-medium">You are not eligible for overtime pay because your monthly wages are above RM {{ number_format(\App\Models\Employee::OT_WAGE_LIMIT_RM) }}.</p>
            @endif
            <div class="grid sm:grid-cols-2 gap-5">
                <div><label for="ot_date" class="{{ $label }}">Date Worked</label><input id="ot_date" type="date" name="start_date" required max="{{ today()->toDateString() }}" value="{{ old('start_date', $staffRequest->start_date?->toDateString()) }}" class="{{ $input }}"></div>
                <div><label for="overtime_hours" class="{{ $label }}">Hours</label><input id="overtime_hours" type="number" name="overtime_hours" required min="0.5" max="12" step="0.5" value="{{ old('overtime_hours', $staffRequest->overtime_hours) }}" class="{{ $input }}"></div>
            </div>
        </fieldset>

        <div>
            <label for="reason" class="{{ $label }}">Reason</label>
            <input id="reason" type="text" name="reason" required minlength="3" maxlength="255" value="{{ old('reason', $staffRequest->reason) }}" class="{{ $input }}">
        </div>

        <div class="pt-4 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">{{ $staffRequest->exists ? 'Save Changes' : 'Submit Request' }}</button>
            <a href="{{ route('requests.index') }}" class="text-[14px] font-medium border-b border-[#14140f] pb-0.5">Back</a>
        </div>
    </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.getElementById('request_type')?.addEventListener('change', (event) => {
    document.querySelectorAll('fieldset[data-type]').forEach((group) => {
        const active = group.dataset.type === event.target.value;
        group.hidden = !active;
        group.disabled = !active;
    });
});
</script>
@endpush
