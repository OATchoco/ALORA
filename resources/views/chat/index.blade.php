@extends('layouts.app')

@section('title', 'RBAC-RAG Agent Chat — ALORA')
@section('heading', 'Pre-Retrieval RBAC-RAG Agent Chat')
@section('subheading', 'Test policy Q&A, pre-retrieval RBAC blocking, and Mamdani Fuzzy Autonomy tiers live against MySQL.')

@section('content')
<div class="space-y-6">
    <!-- Quick-Test Prompt Chips -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Quick-Test Lecturer Prompt Chips</h2>
                <p class="text-xs text-slate-500">Click any scenario below to test Pre-Retrieval RBAC and Mamdani Fuzzy Autonomy for your current role (<strong>{{ auth()->user()->roleLabel() }}</strong>).</p>
            </div>
            @if(count($history) > 0)
                <form method="POST" action="{{ route('chat.clear') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-slate-500 hover:text-rose-600 px-2.5 py-1 rounded-lg border border-slate-200 hover:border-rose-200 transition">
                        Clear Chat
                    </button>
                </form>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($quickPrompts as $chip)
                @php
                    $chipStyles = [
                        'slate' => 'bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-800',
                        'emerald' => 'bg-emerald-50 hover:bg-emerald-100 border-emerald-200 text-emerald-900',
                        'amber' => 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-900',
                        'rose' => 'bg-rose-50 hover:bg-rose-100 border-rose-200 text-rose-900',
                    ];
                @endphp
                <form method="POST" action="{{ route('chat.send') }}">
                    @csrf
                    <input type="hidden" name="prompt" value="{{ $chip['prompt'] }}">
                    <button type="submit" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-medium transition {{ $chipStyles[$chip['color']] }}">
                        <span>{{ $chip['prompt'] }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-white/80 text-[10px] font-bold uppercase tracking-wide">{{ $chip['badge'] }}</span>
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    <!-- Chat Transcript -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
        <div class="p-6 space-y-6 min-h-[380px] max-h-[600px] overflow-y-auto bg-slate-50/50">
            @forelse($history as $item)
                @php
                    $res = $item['response'];
                    $fuzzy = $res['fuzzy'] ?? null;
                    $isBlocked = ($res['status'] ?? '') === 'rbac_blocked';
                    $tierColor = $fuzzy['color'] ?? 'slate';
                    $tierBadgeMap = [
                        'emerald' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                        'amber' => 'bg-amber-100 text-amber-800 border-amber-300',
                        'rose' => 'bg-rose-100 text-rose-800 border-rose-300',
                        'slate' => 'bg-slate-100 text-slate-700 border-slate-300',
                    ];
                @endphp

                <!-- User Prompt Bubble -->
                <div class="flex justify-end">
                    <div class="max-w-xl bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-4 py-3 shadow-sm">
                        <div class="text-sm">{{ $item['prompt'] }}</div>
                        <div class="text-[10px] text-indigo-200 mt-1 text-right">{{ auth()->user()->roleLabel() }} &middot; {{ $item['timestamp'] }}</div>
                    </div>
                </div>

                <!-- ALORA Response Card -->
                <div class="flex justify-start">
                    <div class="w-full max-w-4xl bg-white rounded-2xl rounded-tl-sm border {{ $isBlocked ? 'border-rose-300 ring-1 ring-rose-100' : 'border-slate-200' }} p-5 shadow-sm space-y-4">
                        <!-- Metadata Badges Row -->
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold border border-slate-200">
                                Intent: <span class="font-mono">{{ $res['intent'] }}</span>
                            </span>

                            @if($isBlocked)
                                <span class="px-2.5 py-1 rounded-full bg-rose-600 text-white font-bold shadow-sm">
                                    Pre-Retrieval RBAC Blocked
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">
                                    RBAC Scope: {{ $res['rbac_scope_checked'] }}
                                </span>
                            @endif

                            @if($fuzzy)
                                <span class="px-2.5 py-1 rounded-full font-bold border {{ $tierBadgeMap[$tierColor] }}">
                                    Fuzzy Risk: {{ number_format($fuzzy['risk_score'], 2) }} / 100
                                </span>
                                <span class="px-2.5 py-1 rounded-full font-bold border {{ $tierBadgeMap[$tierColor] }}">
                                    {{ $fuzzy['tier_label'] }}
                                </span>
                            @endif
                        </div>

                        <!-- Main Response Text -->
                        <div class="text-sm leading-relaxed whitespace-pre-line {{ $isBlocked ? 'text-rose-800 font-medium' : 'text-slate-700' }}">
                            {{ $res['message'] }}
                        </div>

                        <!-- Preview Table (Shifts / Attendance / Payroll / Salary) -->
                        @if(!empty($res['table']) && !empty($res['table']['rows']))
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-xs">
                                    <thead class="bg-slate-50">
                                    <tr>
                                        @foreach($res['table']['headers'] as $header)
                                            <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 uppercase tracking-wider">{{ $header }}</th>
                                        @endforeach
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach($res['table']['rows'] as $row)
                                        <tr class="hover:bg-slate-50">
                                            @foreach($row as $cell)
                                                <td class="px-3.5 py-2 text-slate-700 whitespace-nowrap">{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <!-- Citations & Dashboard Link -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            @if(!empty($res['citations']))
                                <div class="text-xs text-slate-500">
                                    <span class="font-semibold text-slate-600">Citation:</span>
                                    {{ implode(' | ', $res['citations']) }}
                                </div>
                            @else
                                <div></div>
                            @endif

                            @if(!empty($res['action_request_id']) && in_array($res['status'], ['tier2_draft_created', 'tier3_hitl_escalated']))
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white text-xs font-semibold transition">
                                    Review Action #{{ $res['action_request_id'] }} in HITL Queue &rarr;
                                </a>
                            @endif
                        </div>

                        <!-- Expandable Fired Mamdani Fuzzy Rules -->
                        @if($fuzzy && !empty($fuzzy['fired_rules']))
                            <details class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-xs">
                                <summary class="cursor-pointer font-semibold text-slate-700 select-none">
                                    Fired Mamdani Fuzzy Rules ({{ count($fuzzy['fired_rules']) }} rules) &amp; Crisp Inputs
                                </summary>
                                <div class="mt-3 space-y-3">
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        <div class="bg-white p-2 rounded border border-slate-200">
                                            <div class="text-[10px] text-slate-400 uppercase">Intent Confidence</div>
                                            <div class="font-bold text-slate-800">{{ $fuzzy['inputs']['intent_confidence'] }}</div>
                                        </div>
                                        <div class="bg-white p-2 rounded border border-slate-200">
                                            <div class="text-[10px] text-slate-400 uppercase">Impact Magnitude</div>
                                            <div class="font-bold text-slate-800">{{ $fuzzy['inputs']['impact_magnitude'] }} / 100</div>
                                        </div>
                                        <div class="bg-white p-2 rounded border border-slate-200">
                                            <div class="text-[10px] text-slate-400 uppercase">Data Sensitivity</div>
                                            <div class="font-bold text-slate-800">{{ $fuzzy['inputs']['data_sensitivity'] }} / 100</div>
                                        </div>
                                        <div class="bg-white p-2 rounded border border-slate-200">
                                            <div class="text-[10px] text-slate-400 uppercase">Reversibility</div>
                                            <div class="font-bold text-slate-800">{{ $fuzzy['inputs']['action_reversibility'] }} / 100</div>
                                        </div>
                                    </div>
                                    <ul class="space-y-1.5">
                                        @foreach($fuzzy['fired_rules'] as $rule)
                                            <li class="flex items-center justify-between gap-3 bg-white px-3 py-1.5 rounded border border-slate-200">
                                                <span><strong class="font-mono text-indigo-700">{{ $rule['id'] }}:</strong> {{ $rule['rule'] }}</span>
                                                <span class="shrink-0 font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                                    &mu; = {{ $rule['firing_strength'] }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-16 space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center mx-auto font-bold text-lg">A</div>
                    <h3 class="text-base font-bold text-slate-800">Ready to test ALORA as {{ auth()->user()->roleLabel() }}</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Click one of the quick-test prompt chips above or type an HR question/action below. Every query is checked by Pre-Retrieval RBAC and scored by our Mamdani Fuzzy Logic controller.
                    </p>
                </div>
            @endforelse
        </div>

        <!-- Prompt Input Bar -->
        <form method="POST" action="{{ route('chat.send') }}" class="p-4 bg-white border-t border-slate-200 flex gap-3">
            @csrf
            <input type="text" name="prompt" required maxlength="500"
                   placeholder="Ask an HR policy question or request an HR action (e.g., 'What is the annual leave policy?')..."
                   class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition shadow-sm">
                Send
            </button>
        </form>
    </div>
</div>
@endsection
