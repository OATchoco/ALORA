@extends('layouts.app')

@section('title', 'Departments — ALORA')
@section('eyebrow', 'HR RECORDS · DEPARTMENT CRUD')
@section('heading', 'Departments')
@section('subheading', 'Manage organizational departments, assigned managers, and relational counts across employees, shifts, and policies.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="text-[14px] text-[#6e6e64]">Showing {{ $departments->count() }} department(s) in MySQL.</div>
        @if(auth()->user()->isHrAdmin())
            <a href="{{ route('departments.create') }}"
               class="px-6 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap cursor-pointer">
                + Add Department
            </a>
        @endif
    </div>

    <div class="grid md:grid-cols-3 gap-5">
        @foreach($departments as $dept)
            <article class="rounded-[28px] bg-[#f5f5eb] p-7 flex flex-col justify-between gap-6">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em]">{{ $dept->code }}</span>
                        <span class="text-[12px] text-[#6e6e64]">{{ $dept->manager->name ?? 'Unassigned' }}</span>
                    </div>
                    <h2 class="text-[24px] font-medium tracking-[-0.02em] text-[#14140f]">{{ $dept->name }}</h2>
                    <p class="text-[14px] text-[#6e6e64] leading-[1.45]">{{ $dept->description ?: 'No description provided.' }}</p>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-[12px] bg-[#ffffff] p-3 text-center">
                            <div class="text-[18px] font-medium tabular-nums text-[#14140f]">{{ $dept->employees_count }}</div>
                            <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Staff</div>
                        </div>
                        <div class="rounded-[12px] bg-[#ffffff] p-3 text-center">
                            <div class="text-[18px] font-medium tabular-nums text-[#14140f]">{{ $dept->shifts_count }}</div>
                            <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Shifts</div>
                        </div>
                        <div class="rounded-[12px] bg-[#ffffff] p-3 text-center">
                            <div class="text-[18px] font-medium tabular-nums text-[#14140f]">{{ $dept->policy_documents_count }}</div>
                            <div class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Policies</div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#d2d2c8] flex items-center justify-between gap-2">
                        <a href="{{ route('departments.show', $dept) }}" class="px-3.5 py-1 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                        @if(auth()->user()->isHrAdmin())
                            <div class="flex items-center gap-3">
                                <a href="{{ route('departments.edit', $dept) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                                <form method="POST" action="{{ route('departments.destroy', $dept) }}" onsubmit="return confirm('Delete department {{ $dept->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">Delete</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
