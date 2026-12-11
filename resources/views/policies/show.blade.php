@extends('layouts.app')

@section('title', $policy->code.' — Policy Document — ALORA')
@section('eyebrow', 'HR RECORDS · RBAC-RAG POLICY DOCUMENT')
@section('heading', $policy->title)
@section('subheading', $policy->code.' · Pre-Retrieval RBAC Scope: '.$policy->access_scope)

@section('content')
@php
    $scopePill = match($policy->access_scope) {
        'hr_admin' => 'bg-[#14140f] text-[#beff50]',
        'manager'  => 'bg-[#ffffff] text-[#14140f] border border-[#14140f]',
        default    => 'bg-[#beff50] text-[#14140f]',
    };
@endphp

<div class="space-y-8 max-w-4xl">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('policies.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to Policies
        </a>
        @if(auth()->user()->isHrAdmin())
            <div class="flex items-center gap-3">
                <a href="{{ route('policies.edit', $policy) }}"
                   class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium">
                    Edit Policy
                </a>
                <form method="POST" action="{{ route('policies.destroy', $policy) }}" onsubmit="return confirm('Delete policy {{ $policy->code }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium transition-colors cursor-pointer">
                        Delete
                    </button>
                </form>
            </div>
        @endif
    </div>

    <article class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-6">
        <div class="flex flex-wrap items-center gap-2.5 pb-5 border-b border-[#d2d2c8]">
            <span class="px-3.5 py-1 rounded-full bg-[#ffffff] border border-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">{{ $policy->code }}</span>
            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] {{ $scopePill }}">Scope: {{ $policy->access_scope }}</span>
            <span class="px-3.5 py-1 rounded-full bg-[#ffffff] text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $policy->category }}</span>
            @if($policy->department)
                <span class="px-3.5 py-1 rounded-full bg-[#ffffff] text-[11px] font-medium text-[#14140f]">{{ $policy->department->name }}</span>
            @endif
        </div>

        <div class="rounded-[18px] bg-[#ffffff] p-6 sm:p-8 text-[16px] leading-[1.6] text-[#14140f] whitespace-pre-line">
            {{ $policy->content }}
        </div>

        <dl class="grid sm:grid-cols-3 gap-4 pt-2 text-[13px]">
            <div class="rounded-[14px] bg-[#ffffff] p-4">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">RAG Keywords</dt>
                <dd class="text-[#14140f] mt-1">{{ $policy->keywords ?: '—' }}</dd>
            </div>
            <div class="rounded-[14px] bg-[#ffffff] p-4">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Updated By</dt>
                <dd class="text-[#14140f] font-medium mt-1">{{ $policy->updatedBy->name ?? 'System' }}</dd>
            </div>
            <div class="rounded-[14px] bg-[#ffffff] p-4">
                <dt class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Last Updated</dt>
                <dd class="text-[#14140f] tabular-nums mt-1">{{ $policy->updated_at->format('d M Y, H:i') }}</dd>
            </div>
        </dl>
    </article>
</div>
@endsection
