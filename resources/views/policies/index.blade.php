@extends('layouts.app')

@section('title', 'Policy Documents (RAG) — ALORA')
@section('eyebrow', 'HR RECORDS · PRE-RETRIEVAL RBAC-RAG CRUD')
@section('heading', 'HR Policy Knowledge Base')
@section('subheading', 'Documents are filtered by your permitted RBAC scope. Any policy added or edited by HR Admin is immediately searchable in Agent Chat.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    <!-- Filter & Create Toolbar -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('policies.index') }}" class="flex-1 min-w-[280px] rounded-[28px] bg-[#f5f5eb] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5 space-y-1">
                <label for="pol-search" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Search</label>
                <input id="pol-search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Code, title, keywords..."
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="pol-scope" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">RBAC Scope</label>
                <select id="pol-scope" name="access_scope" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All Permitted</option>
                    @foreach($allowedScopes as $sc)
                        <option value="{{ $sc }}" @selected(($filters['access_scope'] ?? '') === $sc)>{{ $sc }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 space-y-1">
                <label for="pol-cat" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Category</label>
                <select id="pol-cat" name="category" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                    <option value="">All</option>
                    @foreach(['leave', 'attendance', 'compensation', 'conduct', 'payroll'] as $cat)
                        <option value="{{ $cat }}" @selected(($filters['category'] ?? '') === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium px-4 py-2 cursor-pointer">Filter</button>
                <a href="{{ route('policies.index') }}" class="text-[12px] font-medium text-[#14140f] border-b border-[#14140f]">Reset</a>
            </div>
        </form>

        @if(auth()->user()->isHrAdmin())
            <a href="{{ route('policies.create') }}"
               class="px-6 py-3.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 cursor-pointer">
                + Add Policy
            </a>
        @endif
    </div>

    <!-- Policy Cards -->
    <div class="space-y-4">
        @forelse($policies as $pol)
            @php
                $scopePill = match($pol->access_scope) {
                    'hr_admin' => 'bg-[#14140f] text-[#beff50]',
                    'manager'  => 'bg-[#ffffff] text-[#14140f] border border-[#14140f]',
                    default    => 'bg-[#beff50] text-[#14140f]',
                };
            @endphp
            <article class="rounded-[28px] bg-[#f5f5eb] p-6 sm:p-8 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-2 max-w-3xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full bg-[#ffffff] border border-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">{{ $pol->code }}</span>
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $scopePill }}">Scope: {{ $pol->access_scope }}</span>
                            <span class="px-3 py-1 rounded-full bg-[#ffffff] text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $pol->category }}</span>
                            @if($pol->department)
                                <span class="text-[12px] text-[#6e6e64]">· {{ $pol->department->name }}</span>
                            @endif
                        </div>
                        <h2 class="text-[20px] font-medium tracking-[-0.02em] text-[#14140f]">{{ $pol->title }}</h2>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('policies.show', $pol) }}" class="px-3.5 py-1 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                        @if(auth()->user()->isHrAdmin())
                            <a href="{{ route('policies.edit', $pol) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                            <form method="POST" action="{{ route('policies.destroy', $pol) }}" onsubmit="return confirm('Delete policy {{ $pol->code }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">Delete</button>
                            </form>
                        @endif
                    </div>
                </div>

                <p class="rounded-[18px] bg-[#ffffff] p-5 text-[14px] leading-[1.55] text-[#14140f] whitespace-pre-line">{{ $pol->content }}</p>

                @if($pol->keywords)
                    <div class="text-[12px] text-[#6e6e64]">
                        <span class="uppercase tracking-[0.1em] text-[10px] font-medium">RAG Keywords:</span> {{ $pol->keywords }}
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-[28px] bg-[#f5f5eb] p-10 text-center text-[#6e6e64]">No policy documents match your filter or RBAC scope.</div>
        @endforelse
    </div>

    @if($policies->hasPages())
        <div class="pt-2">{{ $policies->links() }}</div>
    @endif
</div>
@endsection
