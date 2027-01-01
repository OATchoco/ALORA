@extends('layouts.app')

@section('title', 'My Dashboard — ALORA')
@section('heading', 'My Dashboard')
@section('subheading', ($employee ? $employee->employee_code.' · '.$employee->position.' · '.$employee->department->name : auth()->user()->job_title))

@section('content')
<div class="space-y-8">
    <section aria-label="Quick actions" class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        @foreach([
            ['Apply for leave', route('requests.create', ['type' => 'leave'])],
            ['Swap a shift', route('requests.create', ['type' => 'shift_swap'])],
            ['Claim overtime', route('requests.create', ['type' => 'overtime_claim'])],
            ['Ask ALORA', route('chat.index')],
        ] as [$label, $url])
            <a href="{{ $url }}" class="rounded-[18px] border border-[#d2d2c8] hover:bg-[#beff50] hover:border-[#14140f] px-5 py-4 flex items-center justify-between gap-2 text-[15px] font-medium text-[#14140f] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                {{ $label }} <span aria-hidden="true">&rarr;</span>
            </a>
        @endforeach
    </section>

    <!-- My Requests -->
    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8] flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">My Requests</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('requests.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">All Requests</a>
                <a href="{{ route('requests.create') }}" class="px-4 py-2 rounded-full bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[12px] font-medium whitespace-nowrap">+ New Request</a>
            </div>
        </div>
        <div class="divide-y divide-[#d2d2c8]">
            @forelse($myRequests as $staffRequest)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-[13px]">
                    <div class="space-y-0.5">
                        <div class="font-medium text-[#14140f]">{{ $staffRequest->typeLabel() }} · {{ $staffRequest->periodLabel() }}</div>
                        <div class="text-[12px] text-[#6e6e64]">{{ $staffRequest->reference() }} · {{ $staffRequest->reason }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        @include('requests.status')
                        <a href="{{ route('requests.show', $staffRequest) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] text-[12px] font-medium text-[#14140f]">View</a>
                    </div>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-[13px] text-[#6e6e64]">No requests yet. Use the form, or ask ALORA.</div>
            @endforelse
        </div>
    </section>

    @include('dashboard.partials.personal-overview')
</div>
@endsection
