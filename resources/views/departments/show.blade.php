@extends('layouts.app')

@section('title', $department->name.' — Department — ALORA')
@section('eyebrow', 'HR RECORDS · DEPARTMENT OVERVIEW')
@section('heading', $department->name)
@section('subheading', $department->code.' · '.($department->description ?: 'Organizational department record'))

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('departments.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to Departments
        </a>
        @if(auth()->user()->isHrAdmin())
            <div class="flex items-center gap-3">
                <a href="{{ route('departments.edit', $department) }}"
                   class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium">
                    Edit Department
                </a>
                <form method="POST" action="{{ route('departments.destroy', $department) }}" onsubmit="return confirm('Delete department {{ $department->name }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium transition-colors cursor-pointer">
                        Delete
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- Department KPI Strip -->
    <div class="grid sm:grid-cols-4 gap-4">
        <div class="rounded-[28px] bg-[#beff50] p-6">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#14140f]">Department Code</div>
            <div class="text-[32px] font-medium tracking-[-0.03em] text-[#14140f] mt-2">{{ $department->code }}</div>
        </div>
        <div class="rounded-[28px] bg-[#f5f5eb] p-6">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employees</div>
            <div class="text-[32px] font-medium tabular-nums text-[#14140f] mt-2">{{ $department->employees_count }}</div>
        </div>
        <div class="rounded-[28px] bg-[#f5f5eb] p-6">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Shifts</div>
            <div class="text-[32px] font-medium tabular-nums text-[#14140f] mt-2">{{ $department->shifts_count }}</div>
        </div>
        <div class="rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-6">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">Department Manager</div>
            <div class="text-[18px] font-medium text-[#ffffff] mt-3">{{ $department->manager->name ?? 'Unassigned' }}</div>
        </div>
    </div>

    <!-- Employees in Department -->
    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between">
            <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Assigned Employees</h2>
            <span class="text-[12px] tabular-nums text-[#14140f]">{{ $department->employees->count() }} member(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th class="px-5 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Code</th>
                    <th class="px-5 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Name &amp; Position</th>
                    <th class="px-5 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Leave (AL/MC)</th>
                    @if(auth()->user()->isHrAdmin())
                        <th class="px-5 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Base Salary (RM)</th>
                    @endif
                    <th class="px-5 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Profile</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8]">
                @forelse($department->employees as $emp)
                    <tr class="hover:bg-[#f5f5eb]/60">
                        <td class="px-5 py-3.5 font-medium tabular-nums">{{ $emp->employee_code }}</td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium text-[#14140f]">{{ $emp->full_name }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $emp->position }}</div>
                        </td>
                        <td class="px-5 py-3.5 tabular-nums">{{ $emp->annual_leave_balance }}d / {{ $emp->medical_leave_balance }}d</td>
                        @if(auth()->user()->isHrAdmin())
                            <td class="px-5 py-3.5 text-right tabular-nums font-medium">RM {{ number_format((float) $emp->base_salary_rm, 2) }}</td>
                        @endif
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('employees.show', $emp) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f]">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-[#6e6e64]">No employees assigned to this department.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Scoped Policies in Department -->
    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex items-center justify-between">
            <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Department Policies (Permitted RBAC Scopes)</h2>
            <span class="text-[12px] tabular-nums text-[#14140f]">{{ $department->policyDocuments->count() }} document(s)</span>
        </div>
        <div class="divide-y divide-[#d2d2c8]">
            @forelse($department->policyDocuments as $pol)
                <div class="px-6 py-4 flex items-center justify-between gap-4">
                    <div>
                        <div class="font-medium text-[#14140f]">{{ $pol->code }} · {{ $pol->title }}</div>
                        <div class="text-[12px] text-[#6e6e64] mt-0.5">Scope: {{ $pol->access_scope }} · Category: {{ $pol->category }}</div>
                    </div>
                    <a href="{{ route('policies.show', $pol) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] whitespace-nowrap">View</a>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-[13px] text-[#6e6e64]">No accessible policies linked to this department.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
