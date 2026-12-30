@extends('layouts.app')

@section('title', 'Employees Directory — ALORA')
@section('eyebrow', 'HR RECORDS · EMPLOYEE CRUD')
@section('heading', 'Employees Directory')
@section('subheading', auth()->user()->isHrAdmin()
    ? 'Manage simulated Malaysian HR staff records. Confidential RM salary columns are strictly restricted to HR Admin.'
    : 'View all staff and update Operations & Engineering profile details. Confidential RM salaries and HR staff remain restricted to HR Admin.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Filter & Create Toolbar -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('employees.index') }}" class="flex-1 min-w-[280px] rounded-[28px] bg-[#f5f5eb] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5 space-y-1">
                <label for="emp-search" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Search</label>
                <input id="emp-search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, code, email, position..."
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="emp-dept" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Department</label>
                <select id="emp-dept" name="department_id" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 space-y-1">
                <label for="emp-status" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</label>
                <select id="emp-status" name="status" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All</option>
                    @foreach(auth()->user()->isHrAdmin() ? ['active', 'probation', 'inactive', 'removed'] : ['active', 'probation', 'inactive'] as $st)
                        <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium px-4 py-2 cursor-pointer">Filter</button>
                <a href="{{ route('employees.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">Reset</a>
            </div>
        </form>

        @if(auth()->user()->isHrAdmin())
            <a href="{{ route('employees.create') }}"
               class="px-6 py-3.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                + Add Employee
            </a>
        @endif
    </div>

    <!-- Employees Table -->
    <section aria-label="Employees list" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee Roster</span>
            <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $employees->total() }} employee(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Code</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee &amp; Position</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Department</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Leave (AL / MC)</th>
                    @if(auth()->user()->isHrAdmin())
                        <th scope="col" class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Base Salary (RM)</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Allowance (RM)</th>
                    @endif
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Status</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                @forelse($employees as $emp)
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 font-medium tabular-nums text-[#14140f] whitespace-nowrap">{{ $emp->employee_code }}</td>
                        <td class="px-4 py-4">
                            <div class="font-medium text-[#14140f]">{{ $emp->full_name }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $emp->position }} · {{ $emp->email }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[11px] font-medium text-[#14140f]">{{ $emp->department->name }}</span>
                        </td>
                        <td class="px-4 py-4 tabular-nums text-[#14140f] whitespace-nowrap">{{ $emp->annual_leave_balance }}d / {{ $emp->medical_leave_balance }}d</td>
                        @if(auth()->user()->isHrAdmin())
                            <td class="px-4 py-4 text-right tabular-nums font-medium text-[#14140f] whitespace-nowrap">RM {{ number_format((float) $emp->base_salary_rm, 2) }}</td>
                            <td class="px-4 py-4 text-right tabular-nums text-[#6e6e64] whitespace-nowrap">RM {{ number_format((float) $emp->allowance_rm, 2) }}</td>
                        @endif
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $emp->employment_status === 'active' ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#14140f] text-[#f5f5eb]' }}">
                                {{ $emp->employment_status }}
                            </span>
                        </td>
                        @php
                            $canEditRow = auth()->user()->isHrAdmin()
                                || (auth()->user()->isManager() && in_array($emp->department->code, ['OPS', 'ENG'], true));
                        @endphp
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-3">
                            @if($emp->trashed())
                                <form method="POST" action="{{ route('employees.restore', $emp) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-full bg-[#beff50] hover:bg-[#b2f542] text-[12px] font-medium text-[#14140f] cursor-pointer">Restore</button>
                                </form>
                            @else
                            <a href="{{ route('employees.show', $emp) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                            @if($canEditRow)
                                <a href="{{ route('employees.edit', $emp) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                            @endif
                            @if(auth()->user()->isHrAdmin())
                                <form method="POST" action="{{ route('employees.destroy', $emp) }}" onsubmit="return confirm('Delete employee {{ $emp->full_name }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">Delete</button>
                                </form>
                            @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-[#6e6e64]">No employees found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">{{ $employees->links() }}</div>
        @endif
    </section>
</div>
@endsection
