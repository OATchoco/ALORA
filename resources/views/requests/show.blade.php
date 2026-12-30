@extends('layouts.app')

@section('title', $staffRequest->reference().' — ALORA')
@section('eyebrow', 'WORKFLOW · STAFF REQUESTS')
@section('heading', $staffRequest->typeLabel().' '.$staffRequest->reference())
@section('subheading', $staffRequest->employee->full_name.' · '.$staffRequest->periodLabel())

@section('content')
@php
    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]';
    $waitingFor = match($staffRequest->status) {
        'pending_manager' => ($staffRequest->employee->department->manager->name ?? 'Manager').' (Manager)',
        'pending_hr_approval', 'escalated_hr' => 'another HR Admin',
        default => null,
    };
    $steps = ['Submitted' => true, 'Manager or HR review' => $staffRequest->reviewed_at !== null, 'Final decision' => in_array($staffRequest->status, ['approved', 'rejected'], true)];
    $shiftText = fn ($shift) => $shift ? $shift->shift_date->format('D, d M Y').' · '.substr($shift->start_time, 0, 5).'–'.substr($shift->end_time, 0, 5) : 'Shift deleted';
@endphp
<div class="space-y-8 max-w-4xl">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('requests.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">&larr; Back to Requests</a>
        @include('requests.status')
    </div>

    @if($staffRequest->status !== 'cancelled')
        <ol class="grid sm:grid-cols-3 gap-3" aria-label="Progress">
            @foreach($steps as $step => $done)
                <li class="rounded-[14px] px-4 py-3 text-[13px] font-medium {{ $done ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#6e6e64]' }}">{{ $loop->iteration }}. {{ $step }}</li>
            @endforeach
        </ol>
    @endif

    <section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-6">
        <dl class="grid sm:grid-cols-2 gap-5 text-[14px]">
            <div><dt class="{{ $label }}">Employee</dt><dd class="mt-1 font-medium">{{ $staffRequest->employee->full_name }}</dd><dd class="text-[12px] text-[#6e6e64]">{{ $staffRequest->employee->employee_code }} · {{ $staffRequest->employee->department->name }}</dd></div>
            @if($staffRequest->request_type === 'shift_swap')
                <div><dt class="{{ $label }}">Colleague</dt><dd class="mt-1 font-medium">{{ $staffRequest->swapWithEmployee->full_name ?? 'Former employee' }}</dd></div>
                <div><dt class="{{ $label }}">Shift given up</dt><dd class="mt-1">{{ $shiftText($staffRequest->targetShift) }}</dd></div>
                <div><dt class="{{ $label }}">Shift taken</dt><dd class="mt-1">{{ $shiftText($staffRequest->swapWithShift) }}</dd></div>
            @else
                <div><dt class="{{ $label }}">Date</dt><dd class="mt-1 font-medium">{{ $staffRequest->periodLabel() }}</dd></div>
            @endif
            @if($staffRequest->request_type === 'overtime_claim')
                <div><dt class="{{ $label }}">Overtime</dt><dd class="mt-1">{{ $staffRequest->detailLabel() }}@if($staffRequest->manual_ot_amount) · RM {{ number_format((float) $staffRequest->manual_ot_amount, 2) }}@endif</dd></div>
            @endif
            <div><dt class="{{ $label }}">Reason</dt><dd class="mt-1">{{ $staffRequest->reason }}</dd></div>
            <div><dt class="{{ $label }}">Submitted</dt><dd class="mt-1">{{ $staffRequest->created_at->format('d M Y, H:i') }} · {{ $staffRequest->input_channel === 'ai_chat' ? 'AI chat' : 'Form' }}</dd></div>
        </dl>

        @if($staffRequest->checks)
            <div class="space-y-2">
                <h2 class="{{ $label }}">System checks when submitted</h2>
                <ul class="rounded-[18px] bg-[#ffffff] divide-y divide-[#d2d2c8] text-[13px]">
                    @foreach($staffRequest->checks as $check)
                        <li class="px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                            <span><strong class="font-medium">{{ $check['label'] }}:</strong> {{ $check['value'] }}</span>
                            <span class="text-[11px] font-medium {{ $check['ok'] ? 'text-[#6e6e64]' : 'px-2.5 py-0.5 rounded-full bg-[#14140f] text-[#beff50]' }}">{{ $check['ok'] ? 'OK' : 'Check this' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($staffRequest->reviewed_at)
            <div class="rounded-[18px] bg-[#ffffff] p-5 text-[14px]">
                <div class="{{ $label }}">Latest review</div>
                <div class="mt-1 font-medium">{{ $staffRequest->statusLabel() }} · {{ $staffRequest->reviewer->full_name ?? 'HR Admin' }} · {{ $staffRequest->reviewed_at->format('d M Y, H:i') }}</div>
                @if($staffRequest->review_notes) <p class="text-[13px] text-[#6e6e64] mt-1">{{ $staffRequest->review_notes }}</p> @endif
            </div>
        @endif

        @if($canReview)
            <div class="pt-5 border-t border-[#d2d2c8]">@include('requests.review')</div>
        @elseif($waitingFor)
            <p class="text-[13px] text-[#6e6e64]">Waiting for {{ $waitingFor }}.</p>
        @endif

        @if($canEdit)
            <div class="pt-5 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
                <a href="{{ route('requests.edit', $staffRequest) }}" class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[14px] font-medium">Edit</a>
                <form method="POST" action="{{ route('requests.cancel', $staffRequest) }}" onsubmit="return confirm('Cancel this request?')">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[14px] font-medium cursor-pointer">Cancel Request</button>
                </form>
            </div>
        @endif
    </section>

    @if(! auth()->user()->isStaff() && $staffRequest->emailLogs->isNotEmpty())
        <section class="text-[13px] space-y-2">
            <h2 class="{{ $label }}">Emails</h2>
            @foreach($staffRequest->emailLogs as $mail)
                <div><a href="{{ route('emails.show', $mail) }}" class="border-b border-[#14140f]">{{ $mail->subject }}</a> · {{ str_replace('_', ' ', $mail->delivery_status) }}</div>
            @endforeach
        </section>
    @endif
</div>
@endsection
