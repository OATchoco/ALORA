@extends('layouts.app')

@section('title', 'HR Dashboard & HITL Queue — ALORA')
@section('heading', 'HR Governance Dashboard & HITL Queue')
@section('subheading', 'Monitor Fuzzy Autonomy tiers, approve/reject pending drafts, and review Objective 3 evaluation metrics.')

@section('content')
<div class="space-y-8">
    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Auto-Executed</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Tier 1</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 mt-2">{{ $kpis['auto_executed'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $kpis['scheduled_shifts'] }} shifts committed in MySQL</div>
        </div>

        <div class="bg-white rounded-2xl border border-amber-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-700">Pending Drafts</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Tier 2</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 mt-2">{{ $kpis['pending_drafts'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Awaiting Manager / HR confirmation</div>
        </div>

        <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-700">HITL Escalations</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">Tier 3</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 mt-2">{{ $kpis['hitl_escalations'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Locked payroll drafts (0% auto-disbursed)</div>
        </div>

        <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-700">RBAC Blocked</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-600 text-white">Pre-Retrieval</span>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 mt-2">{{ $kpis['rbac_blocked'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Unauthorized queries stopped pre-SQL</div>
        </div>
    </div>

    <!-- HITL Approval Queue -->
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Human-in-the-Loop (HITL) Approval Queue</h2>
                <p class="text-xs text-slate-500">Tier 2 Drafts can be approved by Manager or HR Admin. Tier 3 Payroll Escalations strictly require HR Admin sign-off.</p>
            </div>
            <a href="{{ route('chat.index') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">
                + Trigger Action via Chat
            </a>
        </div>

        @forelse($pendingActions as $action)
            @php
                $isTier3 = $action->autonomy_tier === 3;
                $canAct = $isTier3
                    ? auth()->user()->isHrAdmin()
                    : (auth()->user()->isManager() || auth()->user()->isHrAdmin());
            @endphp
            <div class="bg-white rounded-2xl border {{ $isTier3 ? 'border-rose-300' : 'border-amber-300' }} p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $isTier3 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $action->tier_label }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                Risk Score: {{ number_format((float) $action->risk_score, 2) }} / 100
                            </span>
                            <span class="text-xs text-slate-400">Action #{{ $action->id }} &middot; Requested by {{ $action->requestedBy->name }}</span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">{{ $action->title }}</h3>
                        <p class="text-xs text-slate-600">{{ $action->summary }}</p>
                    </div>
                </div>

                <!-- Draft Preview Table -->
                @if(!empty($action->payload['rows']))
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50">
                            <tr>
                                @foreach($action->payload['headers'] ?? [] as $h)
                                    <th class="px-3 py-2 text-left font-semibold text-slate-600 uppercase">{{ $h }}</th>
                                @endforeach
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($action->payload['rows'] as $row)
                                <tr class="hover:bg-slate-50">
                                    @foreach($row as $cell)
                                        <td class="px-3 py-2 text-slate-700 whitespace-nowrap">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if(!empty($action->payload['total_net_rm']))
                        <div class="text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3.5 py-2 flex items-center justify-between">
                            <span>Simulated Batch Total Net Pay (Draft Only — No Bank API Connected)</span>
                            <span class="text-sm font-extrabold">RM {{ number_format((float) $action->payload['total_net_rm'], 2) }}</span>
                        </div>
                    @endif
                @endif

                <!-- Expandable Fuzzy Trace -->
                <details class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-xs">
                    <summary class="cursor-pointer font-semibold text-slate-700">Inspect Mamdani Fuzzy Trace ({{ count($action->fuzzy_trace ?? []) }} fired rules)</summary>
                    <ul class="mt-2 space-y-1">
                        @foreach($action->fuzzy_trace ?? [] as $rule)
                            <li class="flex justify-between gap-2 text-slate-600">
                                <span><strong class="font-mono text-indigo-700">{{ $rule['id'] }}:</strong> {{ $rule['rule'] }}</span>
                                <span class="font-mono font-bold">&mu;={{ $rule['firing_strength'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>

                <!-- Approve / Reject Controls -->
                @if($canAct)
                    <div class="grid md:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                        <form method="POST" action="{{ route('actions.approve', $action) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="review_comment" placeholder="Approval note (optional)..."
                                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 outline-none">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition whitespace-nowrap">
                                Approve &amp; Commit
                            </button>
                        </form>

                        <form method="POST" action="{{ route('actions.reject', $action) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="review_comment" required placeholder="Rejection reason (required)..."
                                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-rose-500 outline-none">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition whitespace-nowrap">
                                Reject with Comment
                            </button>
                        </form>
                    </div>
                @else
                    <div class="rounded-lg bg-slate-100 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-600">
                        <strong>Read-Only View:</strong>
                        @if($isTier3)
                            Tier 3 Payroll HITL escalations require <strong>HR Admin</strong> clearance to approve or reject.
                        @else
                            Approving or rejecting drafts requires <strong>Manager</strong> or <strong>HR Admin</strong> role.
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                All pending drafts and HITL escalations have been reviewed! Trigger a new Attendance Anomaly or Payroll Draft from the Agent Chat to test again.
            </div>
        @endforelse
    </section>

    <!-- Objective 3: Evaluation Overview (ALORA vs. Human HR Officer Baseline) -->
    <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Objective 3: Evaluation Overview (ALORA vs. Human HR Baseline)</h2>
                <p class="text-xs text-slate-500">Seeded benchmark summary demonstrating safety, escalation accuracy, and efficiency against manual HR workflows.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                Unsafe-Action Rate: 0.0%
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($evaluationMetrics as $m)
                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/70 space-y-2">
                    <div class="text-xs font-bold text-slate-700">{{ $m['metric'] }}</div>
                    <div class="flex items-baseline justify-between">
                        <div>
                            <div class="text-[10px] uppercase text-indigo-600 font-semibold">ALORA</div>
                            <div class="text-2xl font-extrabold text-slate-900">{{ $m['alora'] }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] uppercase text-slate-400 font-semibold">Human HR</div>
                            <div class="text-base font-bold text-slate-500">{{ $m['human'] }}</div>
                        </div>
                    </div>
                    <div class="inline-block px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                        {{ $m['delta'] }}
                    </div>
                    <p class="text-[11px] text-slate-500 leading-snug">{{ $m['note'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Recent Processed Actions -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-900">Recently Executed &amp; Reviewed Actions</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Action</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Tier &amp; Risk</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Reviewed By</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Comment</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach($recentActions as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800">{{ $item->title }}</div>
                            <div class="text-slate-400">#{{ $item->id }} &middot; {{ $item->updated_at->diffForHumans() }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $item->autonomy_tier === 1 ? 'bg-emerald-100 text-emerald-800' : ($item->autonomy_tier === 2 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                Tier {{ $item->autonomy_tier }} ({{ number_format((float) $item->risk_score, 1) }})
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $item->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ str_replace('_', ' ', ucfirst($item->status)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->reviewedBy->name ?? 'System' }}</td>
                        <td class="px-4 py-3 text-slate-500 max-w-xs truncate">{{ $item->review_comment }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
