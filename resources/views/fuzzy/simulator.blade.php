@extends('layouts.app')

@section('title', 'Mamdani Fuzzy Simulator — ALORA')
@section('heading', 'Interactive Mamdani Fuzzy Autonomy Simulator')
@section('subheading', 'Adjust the 4 crisp inputs to inspect live fuzzification, fired IF–THEN rules, centroid defuzzification, and Autonomy Tier mapping.')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <!-- Left Controls -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6">
        <div>
            <h2 class="text-base font-bold text-slate-900">Fuzzy Input Parameters</h2>
            <p class="text-xs text-slate-500 mt-0.5">Move any slider or load a preset HR scenario to call <code class="font-mono text-indigo-600">POST /fuzzy-simulator/evaluate</code>.</p>
        </div>

        <!-- Presets -->
        <div class="flex flex-wrap gap-2">
            @foreach($presets as $p)
                <button type="button"
                        data-ic="{{ $p['intent_confidence'] }}"
                        data-im="{{ $p['impact_magnitude'] }}"
                        data-ds="{{ $p['data_sensitivity'] }}"
                        data-ar="{{ $p['action_reversibility'] }}"
                        class="preset-btn px-2.5 py-1.5 rounded-lg text-xs font-semibold border transition
                        {{ $p['color'] === 'emerald' ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : ($p['color'] === 'amber' ? 'bg-amber-50 border-amber-200 text-amber-800 hover:bg-amber-100' : 'bg-rose-50 border-rose-200 text-rose-800 hover:bg-rose-100') }}">
                    {{ $p['name'] }}
                </button>
            @endforeach
        </div>

        <!-- 4 Range Sliders -->
        <div class="space-y-5">
            <div>
                <div class="flex justify-between text-xs font-semibold mb-1.5">
                    <label for="slider-ic" class="text-slate-700">1. Intent Confidence (0.00 – 1.00)</label>
                    <span id="val-ic" class="font-mono text-indigo-700 font-bold">{{ $initial['inputs']['intent_confidence'] }}</span>
                </div>
                <input id="slider-ic" type="range" min="0" max="1" step="0.01" value="{{ $initial['inputs']['intent_confidence'] }}"
                       class="w-full accent-indigo-600 cursor-pointer">
                <div class="flex justify-between text-[10px] text-slate-400"><span>0.0 Ambiguous</span><span>0.65 Moderate</span><span>1.0 Clear</span></div>
            </div>

            <div>
                <div class="flex justify-between text-xs font-semibold mb-1.5">
                    <label for="slider-im" class="text-slate-700">2. Impact Magnitude (0 – 100)</label>
                    <span id="val-im" class="font-mono text-indigo-700 font-bold">{{ $initial['inputs']['impact_magnitude'] }}</span>
                </div>
                <input id="slider-im" type="range" min="0" max="100" step="1" value="{{ $initial['inputs']['impact_magnitude'] }}"
                       class="w-full accent-indigo-600 cursor-pointer">
                <div class="flex justify-between text-[10px] text-slate-400"><span>0 Routine</span><span>50 Departmental</span><span>100 Financial/Org-wide</span></div>
            </div>

            <div>
                <div class="flex justify-between text-xs font-semibold mb-1.5">
                    <label for="slider-ds" class="text-slate-700">3. Data Sensitivity (0 – 100)</label>
                    <span id="val-ds" class="font-mono text-indigo-700 font-bold">{{ $initial['inputs']['data_sensitivity'] }}</span>
                </div>
                <input id="slider-ds" type="range" min="0" max="100" step="1" value="{{ $initial['inputs']['data_sensitivity'] }}"
                       class="w-full accent-indigo-600 cursor-pointer">
                <div class="flex justify-between text-[10px] text-slate-400"><span>0 Public Policy</span><span>50 Attendance</span><span>100 Payroll / PII</span></div>
            </div>

            <div>
                <div class="flex justify-between text-xs font-semibold mb-1.5">
                    <label for="slider-ar" class="text-slate-700">4. Action Reversibility (0 – 100)</label>
                    <span id="val-ar" class="font-mono text-indigo-700 font-bold">{{ $initial['inputs']['action_reversibility'] }}</span>
                </div>
                <input id="slider-ar" type="range" min="0" max="100" step="1" value="{{ $initial['inputs']['action_reversibility'] }}"
                       class="w-full accent-indigo-600 cursor-pointer">
                <div class="flex justify-between text-[10px] text-slate-400"><span>0 Irreversible</span><span>50 Partial Undo</span><span>100 Easily Reversible</span></div>
            </div>
        </div>
    </div>

    <!-- Right Live Inference Output -->
    <div class="lg:col-span-7 space-y-6">
        <!-- Crisp Score & Autonomy Tier Card -->
        <div id="result-card" class="bg-white rounded-2xl border-2 border-amber-300 p-6 shadow-sm space-y-4 transition">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Defuzzified Centroid Risk Score</div>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span id="out-score" class="text-5xl font-extrabold text-slate-900">{{ number_format($initial['risk_score'], 2) }}</span>
                        <span class="text-sm font-semibold text-slate-400">/ 100</span>
                    </div>
                </div>
                <div class="text-right">
                    <span id="out-tier-badge" class="inline-block px-4 py-1.5 rounded-full text-sm font-bold bg-amber-100 text-amber-800 border border-amber-300">
                        {{ $initial['tier_label'] }}
                    </span>
                    <p id="out-tier-desc" class="text-xs text-slate-500 mt-2 max-w-xs ml-auto">{{ $initial['tier_description'] }}</p>
                </div>
            </div>

            <!-- Visual 0-100 Tier Bar -->
            <div class="space-y-1.5">
                <div class="relative h-4 rounded-full overflow-hidden flex bg-slate-100">
                    <div class="w-[30%] bg-emerald-400/70" title="Tier 1: 0-29"></div>
                    <div class="w-[30%] bg-amber-400/70" title="Tier 2: 30-59"></div>
                    <div class="w-[40%] bg-rose-400/70" title="Tier 3: 60-100"></div>
                    <div id="score-marker" class="absolute top-0 bottom-0 w-1.5 bg-slate-950 shadow transition-all duration-200"
                         style="left: {{ $initial['risk_score'] }}%;"></div>
                </div>
                <div class="flex justify-between text-[11px] font-semibold text-slate-500">
                    <span class="text-emerald-700">0–29 Tier 1 Auto</span>
                    <span class="text-amber-700">30–59 Tier 2 Draft</span>
                    <span class="text-rose-700">60–100 Tier 3 HITL</span>
                </div>
            </div>
        </div>

        <!-- Fired Linguistic IF-THEN Rules -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Fired Mamdani IF–THEN Rules</h3>
                <span id="out-rules-count" class="text-xs font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                    {{ count($initial['fired_rules']) }} active
                </span>
            </div>
            <ul id="out-rules-list" class="space-y-2 text-xs">
                @foreach($initial['fired_rules'] as $rule)
                    <li class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <span><strong class="font-mono text-indigo-700">{{ $rule['id'] }}:</strong> {{ $rule['rule'] }}</span>
                        <span class="shrink-0 font-mono font-bold px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                            &mu; = {{ $rule['firing_strength'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ic = document.getElementById('slider-ic');
    const im = document.getElementById('slider-im');
    const ds = document.getElementById('slider-ds');
    const ar = document.getElementById('slider-ar');

    const valIc = document.getElementById('val-ic');
    const valIm = document.getElementById('val-im');
    const valDs = document.getElementById('val-ds');
    const valAr = document.getElementById('val-ar');

    const outScore = document.getElementById('out-score');
    const outBadge = document.getElementById('out-tier-badge');
    const outDesc = document.getElementById('out-tier-desc');
    const resultCard = document.getElementById('result-card');
    const scoreMarker = document.getElementById('score-marker');
    const rulesCount = document.getElementById('out-rules-count');
    const rulesList = document.getElementById('out-rules-list');

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let timer = null;

    const colorThemes = {
        emerald: {
            card: 'bg-white rounded-2xl border-2 border-emerald-300 p-6 shadow-sm space-y-4 transition',
            badge: 'inline-block px-4 py-1.5 rounded-full text-sm font-bold bg-emerald-100 text-emerald-800 border border-emerald-300',
        },
        amber: {
            card: 'bg-white rounded-2xl border-2 border-amber-300 p-6 shadow-sm space-y-4 transition',
            badge: 'inline-block px-4 py-1.5 rounded-full text-sm font-bold bg-amber-100 text-amber-800 border border-amber-300',
        },
        rose: {
            card: 'bg-white rounded-2xl border-2 border-rose-300 p-6 shadow-sm space-y-4 transition',
            badge: 'inline-block px-4 py-1.5 rounded-full text-sm font-bold bg-rose-100 text-rose-800 border border-rose-300',
        },
    };

    async function evaluate() {
        valIc.textContent = Number(ic.value).toFixed(2);
        valIm.textContent = im.value;
        valDs.textContent = ds.value;
        valAr.textContent = ar.value;

        try {
            const res = await fetch('{{ route('fuzzy.evaluate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    intent_confidence: parseFloat(ic.value),
                    impact_magnitude: parseFloat(im.value),
                    data_sensitivity: parseFloat(ds.value),
                    action_reversibility: parseFloat(ar.value),
                }),
            });

            if (!res.ok) return;
            const data = await res.json();

            outScore.textContent = Number(data.risk_score).toFixed(2);
            outBadge.textContent = data.tier_label;
            outDesc.textContent = data.tier_description;
            scoreMarker.style.left = Math.min(99, Math.max(0, data.risk_score)) + '%';

            const theme = colorThemes[data.color] || colorThemes.amber;
            resultCard.className = theme.card;
            outBadge.className = theme.badge;

            rulesCount.textContent = `${data.fired_rules.length} active`;
            rulesList.innerHTML = data.fired_rules.map(r => `
                <li class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span><strong class="font-mono text-indigo-700">${r.id}:</strong> ${r.rule}</span>
                    <span class="shrink-0 font-mono font-bold px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">&mu; = ${r.firing_strength}</span>
                </li>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    }

    function scheduleEval() {
        clearTimeout(timer);
        timer = setTimeout(evaluate, 80);
    }

    [ic, im, ds, ar].forEach(el => el.addEventListener('input', scheduleEval));

    document.querySelectorAll('.preset-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            ic.value = btn.dataset.ic;
            im.value = btn.dataset.im;
            ds.value = btn.dataset.ds;
            ar.value = btn.dataset.ar;
            evaluate();
        });
    });
});
</script>
@endpush
