@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Employee' : 'Add Employee').' — ALORA')
@section('eyebrow', 'HR RECORDS · EMPLOYEE CRUD')
@section('heading', $isEdit ? 'Edit Employee: '.$employee->employee_code : 'Add New Employee')
@section('subheading', auth()->user()->isHrAdmin()
    ? 'All salary and allowance fields use simulated Malaysian Ringgit (RM) stored in MySQL decimal(10,2).'
    : 'Manager Profile Update (Operations & Engineering). Confidential RM salary and allowance fields remain locked to HR Admin.')

@section('content')
<div class="space-y-8 max-w-3xl">
    @include('partials.crud-nav')

    <form method="POST" action="{{ $isEdit ? route('employees.update', $employee) : route('employees.store') }}"
          class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-6">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="employee_code" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Employee Code</label>
                <input id="employee_code" name="employee_code" type="text" value="{{ old('employee_code', $employee->employee_code) }}" required placeholder="EMP-013"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('employee_code') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="department_id" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Department</label>
                <select id="department_id" name="department_id" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id', $employee->department_id) == $dept->id)>{{ $dept->name }} ({{ $dept->code }})</option>
                    @endforeach
                </select>
                @error('department_id') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="full_name" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Full Name</label>
                <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $employee->full_name) }}" required placeholder="Nur Aina Binti Yusof"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('full_name') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email', $employee->email) }}" required placeholder="aina.yusof@alora.demo"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('email') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="position" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Job Position</label>
                <input id="position" name="position" type="text" value="{{ old('position', $employee->position) }}" required placeholder="Operations Analyst"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('position') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="employment_status" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Employment Status</label>
                <select id="employment_status" name="employment_status" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach(['active', 'probation', 'inactive'] as $st)
                        <option value="{{ $st }}" @selected(old('employment_status', $employee->employment_status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>

            @if(auth()->user()->isHrAdmin())
                <div>
                    <label for="base_salary_rm" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Base Salary (RM)</label>
                    <input id="base_salary_rm" name="base_salary_rm" type="number" step="0.01" min="1500" value="{{ old('base_salary_rm', $employee->base_salary_rm) }}" required placeholder="4200.00"
                           class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] tabular-nums focus:border-[#14140f] focus:outline-none">
                    @error('base_salary_rm') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="allowance_rm" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Monthly Allowance (RM)</label>
                    <input id="allowance_rm" name="allowance_rm" type="number" step="0.01" min="0" value="{{ old('allowance_rm', $employee->allowance_rm) }}" required placeholder="350.00"
                           class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] tabular-nums focus:border-[#14140f] focus:outline-none">
                    @error('allowance_rm') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="ot_exception_reason" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Overtime Exception (Optional)</label>
                    <input id="ot_exception_reason" name="ot_exception_reason" type="text" maxlength="160" value="{{ old('ot_exception_reason', $employee->ot_exception_reason) }}" placeholder="Manual labour, or overtime pay agreed in contract"
                           class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    <p class="mt-1 text-[12px] text-[#6e6e64]">Base salary plus allowance up to RM {{ number_format(\App\Models\Employee::OT_WAGE_LIMIT_RM) }} is eligible for overtime pay. Above that, give a reason here to allow it.</p>
                    @error('ot_exception_reason') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
                </div>
            @else
                <div class="sm:col-span-2 rounded-[18px] bg-[#14140f] text-[#f5f5eb] px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#beff50]">Pre-Retrieval RBAC · Compensation Protected</div>
                        <div class="text-[13px] text-[#d2d2c8]">Base Salary (RM) and Monthly Allowance (RM) are hidden and can only be edited by HR Admin.</div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#30302a] text-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">HR Admin Only</span>
                </div>
            @endif

            <div>
                <label for="annual_leave_balance" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Annual Leave Balance (Days)</label>
                <input id="annual_leave_balance" name="annual_leave_balance" type="number" min="0" max="60" value="{{ old('annual_leave_balance', $employee->annual_leave_balance) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] tabular-nums focus:border-[#14140f] focus:outline-none">
            </div>

            <div>
                <label for="medical_leave_balance" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Medical Leave Balance (Days)</label>
                <input id="medical_leave_balance" name="medical_leave_balance" type="number" min="0" max="60" value="{{ old('medical_leave_balance', $employee->medical_leave_balance) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] tabular-nums focus:border-[#14140f] focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="hired_at" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Hire Date</label>
                <input id="hired_at" name="hired_at" type="date" value="{{ old('hired_at', optional($employee->hired_at)->toDateString() ?? $employee->hired_at) }}" required
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            </div>
        </div>

        <div class="pt-5 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">
                {{ $isEdit ? 'Save Employee Changes' : 'Create Employee' }}
            </button>
            <a href="{{ route('employees.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Cancel</a>
        </div>
    </form>
</div>
@endsection
