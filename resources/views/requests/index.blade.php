@extends('layouts.app')

@section('title', 'Requests — ALORA')
@section('eyebrow', 'WORKFLOW · STAFF REQUESTS')
@section('heading', auth()->user()->isStaff() ? 'My Requests' : 'Staff Requests')
@section('subheading', 'Leave, shift swap and overtime. Staff submit, the Manager decides, then the roster is updated.')

@section('content')
@php
    $pill = 'px-4 py-2 rounded-full text-[12px] font-medium transition-colors border ';
    $on = 'bg-[#beff50] text-[#14140f] border-[#14140f]';
    $off = 'bg-[#f5f5eb] text-[#6e6e64] border-[#d2d2c8] hover:text-[#14140f]';
    $view = $filters['view'] ?? '';
    $type = $filters['type'] ?? '';
    $views = auth()->user()->isStaff() ? [] : ['' => 'All', 'review' => "To review ({$reviewCount})", 'mine' => 'My own'];
@endphp
<div class="space-y-8">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach($views as $value => $label)
                <a href="{{ route('requests.index', array_filter(['view' => $value, 'type' => $type])) }}" class="{{ $pill }}{{ $view === $value ? $on : $off }}">{{ $label }}</a>
            @endforeach
            @if($views) <span class="w-px h-6 bg-[#d2d2c8]" aria-hidden="true"></span> @endif
            @foreach(['' => 'All types', 'leave' => 'Leave', 'shift_swap' => 'Shift swap', 'overtime_claim' => 'Overtime'] as $value => $label)
                <a href="{{ route('requests.index', array_filter(['view' => $view, 'type' => $value])) }}" class="{{ $pill }}{{ $type === $value ? $on : $off }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="{{ route('requests.create') }}" class="px-6 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap">+ New Request</a>
    </div>

    <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#f5f5eb]">
                <tr>
                    @foreach(['Request', 'Employee', 'Date', 'Details', 'Status', ''] as $heading)
                        <th class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $heading }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8]">
                @forelse($staffRequests as $sr)
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $sr->typeLabel() }}</div>
                            <div class="text-[12px] text-[#6e6e64] tabular-nums">{{ $sr->reference() }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $sr->employee->full_name }}</div>
                            <div class="text-[12px] text-[#6e6e64]">{{ $sr->employee->department->name }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap tabular-nums">{{ $sr->periodLabel() }}</td>
                        <td class="px-4 py-4 max-w-xs">
                            @if($sr->request_type !== 'leave') <div>{{ $sr->detailLabel() }}</div> @endif
                            <div class="text-[12px] text-[#6e6e64] truncate">{{ $sr->reason }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">@include('requests.status', ['staffRequest' => $sr])</td>
                        <td class="px-4 py-4 text-right">
                            <a href="{{ route('requests.show', $sr) }}" class="px-3.5 py-1.5 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] text-[12px] font-medium text-[#14140f]">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-10 text-center text-[#6e6e64]">No requests here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($staffRequests->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">{{ $staffRequests->links() }}</div>
        @endif
    </section>
</div>
@endsection
