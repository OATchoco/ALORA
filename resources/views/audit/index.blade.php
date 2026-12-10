@extends('layouts.app')

@section('title', 'Audit Logs — ALORA')
@section('heading', 'System Audit Trail')
@section('subheading', 'Immutable MySQL log of all RBAC-RAG queries, pre-retrieval blocks, Tier 1–3 actions, and HITL approvals.')

@section('content')
<div class="space-y-6">
    <!-- Filters -->
    <form method="GET" action="{{ route('audit.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search prompt, intent, details..."
               class="rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-indigo-500 outline-none">

        <select name="event_type" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white focus:border-indigo-500 outline-none">
            <option value="">All Event Types</option>
            @foreach(['qa_allowed', 'rbac_blocked', 'tier1_auto_executed', 'tier2_draft_created', 'tier3_hitl_escalated', 'hitl_approved', 'hitl_rejected'] as $ev)
                <option value="{{ $ev }}" @selected(($filters['event_type'] ?? '') === $ev)>{{ $ev }}</option>
            @endforeach
        </select>

        <select name="user_role" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white focus:border-indigo-500 outline-none">
            <option value="">All Roles</option>
            <option value="staff" @selected(($filters['user_role'] ?? '') === 'staff')>Staff</option>
            <option value="manager" @selected(($filters['user_role'] ?? '') === 'manager')>Manager</option>
            <option value="hr_admin" @selected(($filters['user_role'] ?? '') === 'hr_admin')>HR Admin</option>
        </select>

        <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white focus:border-indigo-500 outline-none">
            <option value="">All Statuses</option>
            @foreach(['allowed', 'blocked', 'executed', 'pending', 'approved', 'rejected'] as $st)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-semibold px-4 py-2 transition">
                Filter
            </button>
            <a href="{{ route('audit.index') }}" class="rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-600 text-xs font-semibold px-3 py-2 transition">
                Reset
            </a>
        </div>
    </form>

    <!-- Audit Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Timestamp</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">User &amp; Role</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Event &amp; Intent</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Risk / Tier</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Prompt &amp; Details</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    @php
                        $statusBadge = match($log->status) {
                            'blocked', 'rejected' => 'bg-rose-100 text-rose-800',
                            'pending' => 'bg-amber-100 text-amber-800',
                            default => 'bg-emerald-100 text-emerald-800',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500 font-mono">
                            {{ $log->created_at->format('Y-m-d H:i:s') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="font-semibold text-slate-800">{{ $log->user->name ?? 'System' }}</div>
                            <span class="text-[10px] uppercase font-bold text-slate-500">{{ $log->user_role }}</span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="font-mono font-semibold text-indigo-700">{{ $log->event_type }}</div>
                            <div class="text-slate-500">{{ $log->intent ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if($log->autonomy_tier)
                                <span class="px-2 py-0.5 rounded-full font-bold {{ $log->autonomy_tier === 1 ? 'bg-emerald-100 text-emerald-800' : ($log->autonomy_tier === 2 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                    T{{ $log->autonomy_tier }} &middot; {{ number_format((float) $log->risk_score, 1) }}
                                </span>
                            @else
                                <span class="text-slate-400">N/A (RBAC)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $statusBadge }}">
                                {{ ucfirst($log->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 max-w-md">
                            @if($log->prompt_text)
                                <div class="font-medium text-slate-800 mb-0.5">"{{ $log->prompt_text }}"</div>
                            @endif
                            <div class="text-slate-500">{{ $log->details }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-slate-400">No audit logs match your current filters.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
