@extends('layouts.app')

@section('title', 'Audit Logs — ALORA')
@section('eyebrow', 'IMMUTABLE MYSQL GOVERNANCE RECORD')
@section('heading', 'System Audit Trail')
@section('subheading', 'Filter every RBAC-RAG policy query, pre-retrieval block, Tier 1–3 execution, and HITL decision.')

@section('content')
<div class="space-y-8">
    <!-- Warm Parchment Filter Toolbar -->
    <form method="GET" action="{{ route('audit.index') }}" class="rounded-[28px] bg-[#f5f5eb] p-6 sm:p-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
        <div class="lg:col-span-4 space-y-1.5">
            <label for="audit-search" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Keyword Search</label>
            <input id="audit-search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Prompt, intent, or details..."
                   class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
        </div>

        <div class="lg:col-span-3 space-y-1.5">
            <label for="audit-event" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Event Type</label>
            <select id="audit-event" name="event_type"
                    class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                <option value="">All Events</option>
                @foreach($eventTypes as $ev)
                    <option value="{{ $ev }}" @selected(($filters['event_type'] ?? '') === $ev)>{{ $ev }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2 space-y-1.5">
            <label for="audit-role" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">User Role</label>
            <select id="audit-role" name="user_role"
                    class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                <option value="">All Roles</option>
                <option value="staff" @selected(($filters['user_role'] ?? '') === 'staff')>Staff</option>
                <option value="manager" @selected(($filters['user_role'] ?? '') === 'manager')>Manager</option>
                <option value="hr_admin" @selected(($filters['user_role'] ?? '') === 'hr_admin')>HR Admin</option>
            </select>
        </div>

        <div class="lg:col-span-1 space-y-1.5">
            <label for="audit-status" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</label>
            <select id="audit-status" name="status"
                    class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-2.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none cursor-pointer">
                <option value="">All</option>
                @foreach(['allowed', 'blocked', 'executed', 'pending', 'approved', 'rejected'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-3">
            <button type="submit"
                    class="flex-1 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium px-4 py-2.5 whitespace-nowrap transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                Filter
            </button>
            <a href="{{ route('audit.index') }}"
               class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70 whitespace-nowrap">
                Reset
            </a>
        </div>
    </form>

    <!-- Audit Table -->
    <section aria-label="Audit trail table" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#d2d2c8] bg-[#f5f5eb] flex items-center justify-between gap-2">
            <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Recorded Audit Events</h2>
            <span class="text-[12px] font-medium tabular-nums text-[#14140f]">{{ $logs->total() }} total record(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#ffffff]">
                <tr>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Timestamp</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Actor</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Event &amp; Intent</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Tier</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Outcome</th>
                    <th scope="col" class="px-4 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] min-w-[300px]">Prompt &amp; Details</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                @forelse($logs as $log)
                    @php
                        $statusPill = match($log->status) {
                            'blocked', 'rejected' => 'bg-[#14140f] text-[#beff50]',
                            'pending' => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
                            default => 'bg-[#beff50] text-[#14140f]',
                        };
                        $tierPill = match($log->autonomy_tier) {
                            1 => 'bg-[#beff50] text-[#14140f]',
                            2 => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
                            3 => 'bg-[#14140f] text-[#beff50]',
                            default => 'bg-[#f5f5eb] text-[#6e6e64]',
                        };
                    @endphp
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors align-top">
                        <td class="px-4 py-4 whitespace-nowrap tabular-nums text-[#6e6e64] text-[12px]">
                            <div class="text-[#14140f]">{{ $log->created_at->format('Y-m-d') }}</div>
                            <div>{{ $log->created_at->format('H:i:s') }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $log->user->name ?? 'System' }}</div>
                            <span class="mt-1 inline-block px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">{{ $log->user_role }}</span>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="font-medium text-[#14140f]">{{ $log->event_type }}</div>
                            <div class="text-[12px] text-[#6e6e64] mt-0.5">{{ $log->intent ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            @if($log->autonomy_tier)
                                <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] tabular-nums whitespace-nowrap {{ $tierPill }}">
                                    T{{ $log->autonomy_tier }} · {{ number_format((float) $log->risk_score, 1) }}
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[#6e6e64] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">RBAC Gate</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $statusPill }}">
                                {{ ucfirst($log->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 min-w-[300px]">
                            @if($log->prompt_text)
                                <div class="font-medium text-[#14140f] mb-0.5">&ldquo;{{ $log->prompt_text }}&rdquo;</div>
                            @endif
                            <div class="text-[#6e6e64] leading-[1.45]">{{ $log->details }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-[#6e6e64]">No audit logs match the selected filters.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-[#d2d2c8] bg-[#f5f5eb]">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
