@extends('layouts.app')

@section('title', 'RBAC-RAG Agent Chat — ALORA')
@section('eyebrow', 'PRE-RETRIEVAL RBAC-RAG & FUZZY ROUTER')
@section('heading', 'Intelligent HR Agent Chat')
@section('subheading', 'Test role-scoped policy Q&A, pre-SQL RBAC blocking, and deterministic Mamdani Fuzzy Autonomy.')

@section('content')
@php
    $allowedScopes = auth()->user()->allowedPolicyScopes();
    $allScopes = [
        'public'   => 'Public Policies',
        'manager'  => 'Manager Ops & Anomalies',
        'hr_admin' => 'HR Admin Payroll & PII',
    ];
@endphp

<div class="space-y-8">
    <!-- Pre-Retrieval MySQL Gate & Quick-Test Prompt Deck -->
    <section aria-label="RBAC clearance and quick-test prompts" class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-[#d2d2c8]">
            <div class="space-y-1">
                <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Pre-Retrieval MySQL Gate</div>
                <div class="text-[18px] font-medium text-[#14140f]">Active Clearance for {{ auth()->user()->roleLabel() }}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach($allScopes as $scopeKey => $scopeTitle)
                    @php $hasScope = in_array($scopeKey, $allowedScopes, true); @endphp
                    <span class="px-3.5 py-1.5 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0 {{ $hasScope ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#ffffff] text-[#919183] border border-[#d2d2c8]' }}">
                        {{ $hasScope ? '✓' : '×' }} {{ $scopeKey }}
                    </span>
                @endforeach
            </div>
        </div>

        <div class="space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Quick-Test Scenarios</div>
                    <p class="text-[14px] text-[#6e6e64] mt-0.5">Click any chip below to send a live prompt to ALORA.</p>
                </div>
                @if(count($history) > 0)
                    <form method="POST" action="{{ route('chat.clear') }}">
                        @csrf
                        <button type="submit"
                                class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70 transition-opacity whitespace-nowrap cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                            Clear transcript
                        </button>
                    </form>
                @endif
            </div>

            <div class="flex flex-wrap gap-2.5">
                @foreach($quickPrompts as $chip)
                    <form method="POST" action="{{ route('chat.send') }}">
                        @csrf
                        <input type="hidden" name="prompt" value="{{ $chip['prompt'] }}">
                        <button type="submit"
                                class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[13px] font-medium text-[#14140f] transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                            <span>{{ $chip['prompt'] }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap shrink-0">{{ $chip['badge'] }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Conversation Transcript Container -->
    <section aria-label="Conversation transcript" class="rounded-[28px] bg-[#f5f5eb] p-5 sm:p-8 space-y-6">
        <div id="chat-scroll" class="space-y-6 min-h-[380px] max-h-[620px] overflow-y-auto pr-1">
            @forelse($history as $item)
                @php
                    $res = $item['response'];
                    $fuzzy = $res['fuzzy'] ?? null;
                    $isBlocked = ($res['status'] ?? '') === 'rbac_blocked';
                    $tier = $fuzzy['autonomy_tier'] ?? null;
                    $tierPill = match($tier) {
                        1 => 'bg-[#beff50] text-[#14140f]',
                        2 => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
                        3 => 'bg-[#14140f] text-[#beff50]',
                        default => 'bg-[#f5f5eb] text-[#6e6e64]',
                    };
                @endphp

                <!-- User Prompt Bubble (Deep Charcoal Island) -->
                <div class="flex justify-end">
                    <div class="max-w-xl rounded-[28px] rounded-tr-[8px] bg-[#30302a] text-[#ffffff] px-6 py-4">
                        <div class="text-[15px] font-normal leading-[1.5]">{{ $item['prompt'] }}</div>
                        <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#b9b9b7] mt-2 text-right">
                            {{ auth()->user()->roleLabel() }} · {{ $item['timestamp'] }}
                        </div>
                    </div>
                </div>

                <!-- ALORA Response Card -->
                <div class="flex justify-start">
                    @if($isBlocked)
                        <!-- Inverted Off-Black Island for Pre-Retrieval RBAC Blocked -->
                        <article class="w-full max-w-4xl rounded-[28px] rounded-tl-[8px] bg-[#14140f] text-[#f5f5eb] p-6 sm:p-8 space-y-5">
                            <div class="flex flex-wrap items-center gap-2 pb-4 border-b border-[#30302a]">
                                <span class="px-3.5 py-1 rounded-full bg-[#beff50] text-[#14140f] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                                    Pre-Retrieval RBAC Blocked
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[#30302a] text-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                                    Intent: {{ $res['intent'] }}
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[#30302a] text-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                                    Required: {{ $res['rbac_scope_checked'] }}
                                </span>
                            </div>
                            <div class="text-[15px] font-normal leading-[1.55] text-[#f5f5eb] whitespace-pre-line">
                                {{ $res['message'] }}
                            </div>
                        </article>
                    @else
                        <!-- Clean Pure White Editorial Surface Card -->
                        <article class="w-full max-w-4xl rounded-[28px] rounded-tl-[8px] bg-[#ffffff] p-6 sm:p-8 space-y-5">
                            <!-- Governance Telemetry Pills -->
                            <div class="flex flex-wrap items-center gap-2 pb-4 border-b border-[#d2d2c8]">
                                <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[#14140f] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                                    Intent: {{ $res['intent'] }}
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[#6e6e64] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                                    RBAC: {{ $res['rbac_scope_checked'] }}
                                </span>
                                @if(!empty($res['understood_by']))
                                    <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[#6e6e64] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                                        Read by: {{ $res['understood_by'] }}
                                    </span>
                                @endif
                                @if($fuzzy)
                                    <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[#14140f] text-[11px] font-medium uppercase tracking-[0.1em] tabular-nums whitespace-nowrap shrink-0">
                                        Risk {{ number_format($fuzzy['risk_score'], 2) }}/100
                                    </span>
                                    <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0 {{ $tierPill }}">
                                        {{ $fuzzy['tier_label'] }}
                                    </span>
                                @endif
                            </div>

                            <!-- Response Body -->
                            <div class="text-[15px] font-normal leading-[1.55] text-[#14140f] whitespace-pre-line">
                                {{ $res['message'] }}
                            </div>

                            <!-- Preview Data Table -->
                            @if(!empty($res['table']) && !empty($res['table']['rows']))
                                <div class="overflow-x-auto rounded-[18px] border border-[#d2d2c8]">
                                    <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                                        <thead class="bg-[#f5f5eb]">
                                        <tr>
                                            @foreach($res['table']['headers'] as $header)
                                                <th scope="col" class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">{{ $header }}</th>
                                            @endforeach
                                        </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                                        @foreach($res['table']['rows'] as $row)
                                            <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                                                @foreach($row as $cIdx => $cell)
                                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums {{ $cIdx === 0 ? 'font-medium text-[#14140f]' : 'font-normal text-[#14140f]' }}">{{ $cell }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <!-- Citations & HITL Action Link -->
                            <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                                @if(!empty($res['citations']))
                                    <div class="flex flex-wrap items-center gap-2 text-[12px] text-[#6e6e64]">
                                        <span class="uppercase tracking-[0.1em] text-[10px] font-medium">Source</span>
                                        @foreach($res['citations'] as $cit)
                                            <span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[#14140f] text-[12px]">{{ $cit }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <div></div>
                                @endif

                                @if(!empty($res['action_request_id']) && in_array($res['status'], ['tier2_draft_created', 'tier3_hitl_escalated']))
                                    <a href="{{ route('dashboard') }}"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                                        <span>Review Action #{{ $res['action_request_id'] }} in HITL Queue &rarr;</span>
                                    </a>
                                @elseif(!empty($res['staff_request_id']))
                                    <a href="{{ route('requests.show', $res['staff_request_id']) }}"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                                        Open Request #SR-{{ $res['staff_request_id'] }} &rarr;
                                    </a>
                                @elseif(($res['status'] ?? '') === 'tier1_auto_executed')
                                    <a href="{{ route('shifts.index', ['week' => $res['roster_week'] ?? 'next']) }}"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                                        <span>{{ $res['roster_label'] ?? "Open Next Week's Roster Board" }} &rarr;</span>
                                    </a>
                                @endif
                            </div>

                            <!-- Expandable Mamdani Fuzzy Inference Trace -->
                            @if($fuzzy && !empty($fuzzy['fired_rules']))
                                <details class="rounded-[18px] bg-[#f5f5eb] overflow-hidden text-[13px]">
                                    <summary class="cursor-pointer px-5 py-3.5 font-medium text-[#14140f] select-none flex items-center justify-between gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                                        <span>Mamdani Fuzzy Inference Trace ({{ count($fuzzy['fired_rules']) }} fired rules)</span>
                                        <span class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap shrink-0">Expand</span>
                                    </summary>
                                    <div class="px-5 pb-5 pt-3 border-t border-[#d2d2c8] space-y-4">
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                            <div class="rounded-[12px] bg-[#ffffff] p-3.5">
                                                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Intent Confidence</div>
                                                <div class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ number_format($fuzzy['inputs']['intent_confidence'], 2) }}</div>
                                                <p class="text-[12px] leading-[1.45] text-[#6e6e64] mt-1">{{ $fuzzy['basis']['intent_confidence'] ?? '' }}</p>
                                            </div>
                                            <div class="rounded-[12px] bg-[#ffffff] p-3.5">
                                                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Impact Magnitude</div>
                                                <div class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $fuzzy['inputs']['impact_magnitude'] }}/100</div>
                                                <p class="text-[12px] leading-[1.45] text-[#6e6e64] mt-1">{{ $fuzzy['basis']['impact_magnitude'] ?? '' }}</p>
                                            </div>
                                            <div class="rounded-[12px] bg-[#ffffff] p-3.5">
                                                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Data Sensitivity</div>
                                                <div class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $fuzzy['inputs']['data_sensitivity'] }}/100</div>
                                                <p class="text-[12px] leading-[1.45] text-[#6e6e64] mt-1">{{ $fuzzy['basis']['data_sensitivity'] ?? '' }}</p>
                                            </div>
                                            <div class="rounded-[12px] bg-[#ffffff] p-3.5">
                                                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Reversibility</div>
                                                <div class="text-[18px] font-medium tabular-nums text-[#14140f] mt-1">{{ $fuzzy['inputs']['action_reversibility'] }}/100</div>
                                                <p class="text-[12px] leading-[1.45] text-[#6e6e64] mt-1">{{ $fuzzy['basis']['action_reversibility'] ?? '' }}</p>
                                            </div>
                                        </div>
                                        <ul class="space-y-2">
                                            @foreach($fuzzy['fired_rules'] as $rule)
                                                @php $pct = min(100, max(4, (float) $rule['firing_strength'] * 100)); @endphp
                                                <li class="rounded-[12px] bg-[#ffffff] p-3.5 space-y-2">
                                                    <div class="flex items-center justify-between gap-3">
                                                        <span class="text-[#14140f]"><span class="font-medium">{{ $rule['id'] }}</span> · {{ $rule['rule'] }}</span>
                                                        <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[#14140f] text-[11px] font-medium tabular-nums whitespace-nowrap shrink-0">&mu; = {{ $rule['firing_strength'] }}</span>
                                                    </div>
                                                    <div class="h-1.5 rounded-full bg-[#d2d2c8] overflow-hidden" aria-hidden="true">
                                                        <div class="h-full rounded-full {{ $rule['consequent'] === 'LOW' ? 'bg-[#beff50]' : 'bg-[#14140f]' }}" style="width: {{ $pct }}%"></div>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </details>
                            @endif
                        </article>
                    @endif
                </div>
            @empty
                <div class="rounded-[28px] bg-[#ffffff] py-16 px-6 text-center max-w-lg mx-auto space-y-3">
                    <div class="inline-block px-3.5 py-1 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em]">
                        Ready · {{ auth()->user()->roleLabel() }}
                    </div>
                    <h2 class="text-[24px] font-medium tracking-[-0.02em] text-[#14140f]">Start a governed HR session</h2>
                    <p class="text-[14px] text-[#6e6e64] leading-[1.5]">
                        Click any quick-test chip above or type a custom HR policy query or operational request below.
                    </p>
                </div>
            @endforelse
        </div>

        <!-- Prompt Input Bar -->
        <form method="POST" action="{{ route('chat.send') }}" class="pt-4 border-t border-[#d2d2c8] flex flex-col sm:flex-row gap-3">
            @csrf
            <label for="chat-prompt" class="sr-only">Enter HR policy question or action request</label>
            <input id="chat-prompt" type="text" name="prompt" value="{{ old('prompt') }}" required maxlength="500"
                   placeholder="Ask an HR policy question or request an action (e.g., 'What is the annual leave policy?')..."
                   class="flex-1 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-4 py-3 text-[15px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
            <button type="submit"
                    class="rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium px-7 py-3 whitespace-nowrap shrink-0 transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                Send prompt &rarr;
            </button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const scrollBox = document.getElementById('chat-scroll');
    if (scrollBox) scrollBox.scrollTop = scrollBox.scrollHeight;
});
</script>
@endpush
