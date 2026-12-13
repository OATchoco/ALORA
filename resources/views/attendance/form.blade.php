@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Attendance' : 'Log Attendance').' — ALORA')
@section('eyebrow', 'HR RECORDS · ATTENDANCE CRUD')
@section('heading', $isEdit ? 'Edit Attendance #'.$attendance->id : (auth()->user()->isHrAdmin() ? 'Log Attendance Record' : 'Log Missing Attendance (Forgot Clock-In)'))
@section('subheading', auth()->user()->isHrAdmin()
    ? 'Late minutes are calculated automatically when Actual Clock-In is after Scheduled In.'
    : 'Use this form only when a staff member forgot to clock in. Existing clock-in records cannot be altered by Managers.')

@section('content')
<div class="space-y-8 max-w-2xl">
    @include('partials.crud-nav')

    <form method="POST" action="{{ $isEdit ? route('attendance.update', $attendance) : route('attendance.store') }}"
          class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-5">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label for="employee_id" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Employee</label>
                <select id="employee_id" name="employee_id" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('employee_id', $attendance->employee_id) == $emp->id)>{{ $emp->employee_code }} — {{ $emp->full_name }} ({{ $emp->department->name }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="attendance_date" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Attendance Date</label>
                <input id="attendance_date" name="attendance_date" type="date" value="{{ old('attendance_date', optional($attendance->attendance_date)->toDateString() ?? $attendance->attendance_date) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('attendance_date') <p class="mt-1.5 text-[12px] font-medium text-[#14140f]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="status" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Status</label>
                <select id="status" name="status" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach(['present', 'late', 'absent', 'on_leave'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $attendance->status) === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="scheduled_in" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Scheduled Clock-In</label>
                <input id="scheduled_in" name="scheduled_in" type="time" value="{{ old('scheduled_in', substr((string) $attendance->scheduled_in, 0, 5)) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>

            <div>
                <label for="actual_in" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Actual Clock-In</label>
                <input id="actual_in" name="actual_in" type="time" value="{{ old('actual_in', $attendance->actual_in ? substr((string) $attendance->actual_in, 0, 5) : '') }}"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="actual_out" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Actual Clock-Out (Optional)</label>
                <input id="actual_out" name="actual_out" type="time" value="{{ old('actual_out', $attendance->actual_out ? substr((string) $attendance->actual_out, 0, 5) : '') }}"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="remarks" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">
                    Remarks {{ auth()->user()->isHrAdmin() ? '(Optional)' : '(Required — Audit Reason)' }}
                </label>
                <input id="remarks" name="remarks" type="text" value="{{ old('remarks', $attendance->remarks) }}"
                       @if(!auth()->user()->isHrAdmin()) required @endif
                       placeholder="{{ auth()->user()->isHrAdmin() ? 'e.g. Verified attendance adjustment' : 'e.g. Staff forgot to clock in — verified by Operations Manager' }}"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('remarks') <p class="mt-1.5 text-[12px] font-medium text-[#14140f]">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="pt-4 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">
                {{ $isEdit ? 'Save Attendance Changes' : 'Save Attendance Record' }}
            </button>
            <a href="{{ route('attendance.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Cancel</a>
        </div>
    </form>
</div>
@endsection
