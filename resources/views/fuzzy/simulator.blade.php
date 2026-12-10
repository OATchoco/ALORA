@extends('layouts.app')

@section('title', 'Mamdani Fuzzy Simulator — ALORA')
@section('eyebrow', 'INTERACTIVE MAMDANI INFERENCE ENGINE')
@section('heading', 'Fuzzy Autonomy Simulator')
@section('subheading', 'Adjust the four crisp parameters to observe live fuzzification, fired IF–THEN rules, and centroid defuzzification.')

@section('content')
@php
    $initAngle = -90 + ((float) $initial['risk_score'] / 100) * 180;
    $initTier = (int) $initial['autonomy_tier'];
    $initCardClass = match($initTier) {
        1 => 'rounded-[28px] bg-[#beff50] text-[#14140f] p-7 sm:p-9 space-y-6 transition-colors duration-150',
        3 => 'rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-7 sm:p-9 space-y-6 transition-colors duration-150',
        default => 'rounded-[28px] bg-[#f5f5eb] text-[#14140f] p-7 sm:p-9 space-y-6 transition-colors duration-150',
    };
    $initBadgeClass = match($initTier) {
        1 => 'inline-flex items-center px-4 py-1.5 rounded-full text-[12px] font-medium uppercase tracking-[0.1em] bg-[#14140f] text-[#beff50]',
        3 => 'inline-flex items-center px-4 py-1.5 rounded-full text-[12px] font-medium uppercase tracking-[0.1em] bg-[#beff50] text-[#14140f]',
        default => 'inline-flex items-center px-4 py-1.5 rounded-full text-[12px] font-medium uppercase tracking-[0.1em] bg-[#ffffff] text-[#14140f] border border-[#14140f]',
    };
@endphp

<div class="grid lg:grid-cols-12 gap-6 items-start">
    <!-- Left Column: Warm Parchment Parameter Deck -->
    <section aria-label="Fuzzy input parameters" class="lg:col-span-5 rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-7">
        <div class="space-y-1.5">
            <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Crisp Inputs</div>
            <h2 class="text-[24px] font-medium tracking-[-0.02em] text-[#14140f]">Inference Parameters</h2>
            <p class="text-[13px] text-[#6e6e64]">Slide any input or select a preset to call <span class="text-[#14140f] font-medium">POST /fuzzy-simulator/evaluate</span>.</p>
        </div>

        <!-- Scenario Presets -->
        <div class="space-y-2.5">
            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">HR Scenario Presets</div>
            <div class="flex flex-wrap gap-2">
                @foreach($presets as $p)
                    <button type="button"
                            data-ic="{{ $p['intent_confidence'] }}"
                            data-im="{{ $p['impact_magnitude'] }}"
                            data-ds="{{ $p['data_sensitivity'] }}"
                            data-ar="{{ $p['action_reversibility'] }}"
                            class="preset-btn px-3.5 py-1.5 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                        {{ $p['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- 4 Tactile Range Sliders -->
        <div class="space-y-5 pt-5 border-t border-[#d2d2c8]">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="slider-ic" class="text-[14px] font-medium text-[#14140f]">1. Intent Confidence</label>
                    <span id="val-ic" class="px-3 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] tabular-nums text-[12px] font-medium text-[#14140f]">{{ number_format($initial['inputs']['intent_confidence'], 2) }}</span>
                </div>
                <input id="slider-ic" type="range" min="0" max="1" step="0.01" value="{{ $initial['inputs']['intent_confidence'] }}" class="w-full alora-slider">
                <div class="flex justify-between text-[11px] text-[#6e6e64]"><span>0.00 Ambiguous</span><span>0.65 Moderate</span><span>1.00 Clear</span></div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="slider-im" class="text-[14px] font-medium text-[#14140f]">2. Impact Magnitude</label>
                    <span id="val-im" class="px-3 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] tabular-nums text-[12px] font-medium text-[#14140f]">{{ $initial['inputs']['impact_magnitude'] }}</span>
                </div>
                <input id="slider-im" type="range" min="0" max="100" step="1" value="{{ $initial['inputs']['impact_magnitude'] }}" class="w-full alora-slider">
                <div class="flex justify-between text-[11px] text-[#6e6e64]"><span>0 Routine</span><span>50 Departmental</span><span>100 Financial</span></div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="slider-ds" class="text-[14px] font-medium text-[#14140f]">3. Data Sensitivity</label>
                    <span id="val-ds" class="px-3 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] tabular-nums text-[12px] font-medium text-[#14140f]">{{ $initial['inputs']['data_sensitivity'] }}</span>
                </div>
                <input id="slider-ds" type="range" min="0" max="100" step="1" value="{{ $initial['inputs']['data_sensitivity'] }}" class="w-full alora-slider">
                <div class="flex justify-between text-[11px] text-[#6e6e64]"><span>0 Public</span><span>50 Attendance</span><span>100 Payroll / PII</span></div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="slider-ar" class="text-[14px] font-medium text-[#14140f]">4. Action Reversibility</label>
                    <span id="val-ar" class="px-3 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] tabular-nums text-[12px] font-medium text-[#14140f]">{{ $initial['inputs']['action_reversibility'] }}</span>
                </div>
                <input id="slider-ar" type="range" min="0" max="100" step="1" value="{{ $initial['inputs']['action_reversibility'] }}" class="w-full alora-slider">
                <div class="flex justify-between text-[11px] text-[#6e6e64]"><span>0 Irreversible</span><span>50 Partial</span><span>100 Reversible</span></div>
            </div>
        </div>

        <!-- Live Fuzzification Degrees Matrix -->
        <div class="pt-5 border-t border-[#d2d2c8] space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Fuzzification Degrees <span class="normal-case">(&mu;)</span></h3>
                <span class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64]">Low · Med · High</span>
            </div>
            <div id="membership-matrix" class="space-y-2.5">
                @foreach([
                    'intent_confidence' => 'Intent Confidence',
                    'impact_magnitude' => 'Impact Magnitude',
                    'data_sensitivity' => 'Data Sensitivity',
                    'action_reversibility' => 'Reversibility',
                ] as $mKey => $mLabel)
                    @php $sets = $initial['memberships'][$mKey] ?? ['low' => 0, 'medium' => 0, 'high' => 0]; @endphp
                    <div class="rounded-[14px] bg-[#ffffff] p-3.5 space-y-2" data-member-var="{{ $mKey }}">
                        <div class="flex items-center justify-between text-[12px]">
                            <span class="font-medium text-[#14140f]">{{ $mLabel }}</span>
                            <span class="tabular-nums text-[#6e6e64] member-nums">
                                L:{{ number_format($sets['low'], 2) }} · M:{{ number_format($sets['medium'], 2) }} · H:{{ number_format($sets['high'], 2) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5">
                            <div class="h-1.5 rounded-full bg-[#f5f5eb] overflow-hidden"><div class="h-full bg-[#beff50] member-bar-low transition-all duration-150" style="width: {{ $sets['low'] * 100 }}%"></div></div>
                            <div class="h-1.5 rounded-full bg-[#f5f5eb] overflow-hidden"><div class="h-full bg-[#6e6e64] member-bar-medium transition-all duration-150" style="width: {{ $sets['medium'] * 100 }}%"></div></div>
                            <div class="h-1.5 rounded-full bg-[#f5f5eb] overflow-hidden"><div class="h-full bg-[#14140f] member-bar-high transition-all duration-150" style="width: {{ $sets['high'] * 100 }}%"></div></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Right Column: Tonal Risk Surface + Fired Rules -->
    <div class="lg:col-span-7 space-y-6">
        <!-- Dynamic Tonal Surface Card (shifts between Lime / Parchment / Charcoal) -->
        <section id="result-card" aria-label="Defuzzified risk score and autonomy tier" class="{{ $initCardClass }}">
            <div class="grid sm:grid-cols-12 gap-6 items-center">
                <!-- SVG Semicircular Risk Gauge -->
                <div class="sm:col-span-5 flex flex-col items-center">
                    <div class="rounded-[18px] bg-[#ffffff] px-4 pt-4 pb-3 w-full flex flex-col items-center">
                        <svg viewBox="0 0 220 140" class="w-full max-w-[210px]" role="img" aria-label="Risk score semicircular gauge from 0 to 100">
                            <!-- Track -->
                            <path d="M 20 120 A 90 90 0 0 1 200 120" fill="none" stroke="#f5f5eb" stroke-width="16" stroke-linecap="butt"/>
                            <!-- Tier 1 Electric Lime (0-30%) -->
                            <path d="M 20 120 A 90 90 0 0 1 57.1 47.2" fill="none" stroke="#beff50" stroke-width="16"/>
                            <!-- Tier 2 Warm Stone (30-60%) -->
                            <path d="M 57.1 47.2 A 90 90 0 0 1 137.8 34.4" fill="none" stroke="#919183" stroke-width="16"/>
                            <!-- Tier 3 Off-Black Ink (60-100%) -->
                            <path d="M 137.8 34.4 A 90 90 0 0 1 200 120" fill="none" stroke="#14140f" stroke-width="16"/>
                            <!-- Rotating Needle -->
                            <g id="gauge-needle" style="transform-origin: 110px 120px; transform: rotate({{ $initAngle }}deg); transition: transform 200ms ease-out;">
                                <line x1="110" y1="120" x2="110" y2="44" stroke="#14140f" stroke-width="3.5" stroke-linecap="round"/>
                                <circle cx="110" cy="120" r="7" fill="#14140f"/>
                                <circle cx="110" cy="120" r="3" fill="#beff50"/>
                            </g>
                            <text x="16" y="136" class="fill-[#6e6e64] text-[10px]">0</text>
                            <text x="103" y="15" class="fill-[#6e6e64] text-[10px]">50</text>
                            <text x="190" y="136" class="fill-[#6e6e64] text-[10px]">100</text>
                        </svg>
                        <div class="flex items-baseline gap-1.5">
                            <span id="out-score" class="text-[40px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">{{ number_format($initial['risk_score'], 2) }}</span>
                            <span class="text-[13px] text-[#6e6e64]">/ 100</span>
                        </div>
                        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mt-1">Centroid Score</div>
                    </div>
                </div>

                <!-- Live Tier Announcement -->
                <div class="sm:col-span-7 space-y-4" role="status" aria-atomic="true">
                    <div id="out-eyebrow" class="text-[11px] font-medium uppercase tracking-[0.1em] opacity-75">Assigned Autonomy Tier</div>
                    <div>
                        <span id="out-tier-badge" class="{{ $initBadgeClass }}">
                            {{ $initial['tier_label'] }}
                        </span>
                    </div>
                    <p id="out-tier-desc" class="text-[15px] font-normal leading-[1.5] opacity-90">{{ $initial['tier_description'] }}</p>

                    <!-- Tier Scale Bar -->
                    <div class="pt-2 space-y-1.5">
                        <div class="relative h-2.5 rounded-full overflow-hidden flex bg-[#ffffff] border border-[#d2d2c8]">
                            <div class="w-[30%] bg-[#beff50]"></div>
                            <div class="w-[30%] bg-[#919183]"></div>
                            <div class="w-[40%] bg-[#14140f]"></div>
                            <div id="score-marker" class="absolute top-0 bottom-0 w-1.5 bg-[#ffffff] ring-1 ring-[#14140f] transition-all duration-200" style="left: {{ $initial['risk_score'] }}%;"></div>
                        </div>
                        <div class="flex justify-between text-[10px] font-medium uppercase tracking-[0.1em] opacity-80">
                            <span>0–29 Auto</span>
                            <span>30–59 Draft</span>
                            <span>60–100 HITL</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Fired Linguistic IF-THEN Rules Card -->
        <section aria-label="Fired Mamdani IF-THEN rules" class="rounded-[28px] bg-[#ffffff] border border-[#d2d2c8] p-7 sm:p-9 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Rule Evaluation Trace</div>
                    <h2 class="text-[22px] font-medium tracking-[-0.02em] text-[#14140f] mt-0.5">Fired Mamdani IF–THEN Rules</h2>
                </div>
                <span id="out-rules-count" class="px-3.5 py-1 rounded-full bg-[#f5f5eb] text-[#14140f] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                    {{ count($initial['fired_rules']) }} active
                </span>
            </div>

            <ul id="out-rules-list" class="space-y-3 text-[14px]">
                @foreach($initial['fired_rules'] as $rule)
                    @php
                        $pct = min(100, max(4, (float) $rule['firing_strength'] * 100));
                        $cPill = $rule['consequent'] === 'HIGH'
                            ? 'bg-[#14140f] text-[#beff50]'
                            : ($rule['consequent'] === 'MEDIUM' ? 'bg-[#ffffff] text-[#14140f] border border-[#14140f]' : 'bg-[#beff50] text-[#14140f]');
                        $barColor = $rule['consequent'] === 'LOW' ? 'bg-[#beff50]' : ($rule['consequent'] === 'MEDIUM' ? 'bg-[#6e6e64]' : 'bg-[#14140f]');
                    @endphp
                    <li class="rounded-[18px] bg-[#f5f5eb] p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-[#14140f] leading-[1.45]"><span class="font-medium">{{ $rule['id'] }}</span> · {{ $rule['rule'] }}</span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $cPill }}">{{ $rule['consequent'] }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] tabular-nums text-[11px] font-medium text-[#14140f] whitespace-nowrap">&mu; = {{ $rule['firing_strength'] }}</span>
                            </div>
                        </div>
                        <div class="h-1.5 rounded-full bg-[#d2d2c8] overflow-hidden" aria-hidden="true">
                            <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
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
    const gaugeNeedle = document.getElementById('gauge-needle');
    const rulesCount = document.getElementById('out-rules-count');
    const rulesList = document.getElementById('out-rules-list');

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let timer = null;

    // DESIGN.md tonal surface shifts (Tier 1 Lime -> Tier 2 Parchment -> Tier 3 Dark Island)
    const tierThemes = {
        1: {
            card: 'rounded-[28px] bg-[#beff50] text-[#14140f] p-7 sm:p-9 space-y-6 transition-colors duration-150',
            badge: 'inline-flex items-center px-4 py-1.5 rounded-full text-[12px] font-medium uppercase tracking-[0.1em] bg-[#14140f] text-[#beff50]',
        },
        2: {
            card: 'rounded-[28px] bg-[#f5f5eb] text-[#14140f] p-7 sm:p-9 space-y-6 transition-colors duration-150',
            badge: 'inline-flex items-center px-4 py-1.5 rounded-full text-[12px] font-medium uppercase tracking-[0.1em] bg-[#ffffff] text-[#14140f] border border-[#14140f]',
        },
        3: {
            card: 'rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-7 sm:p-9 space-y-6 transition-colors duration-150',
            badge: 'inline-flex items-center px-4 py-1.5 rounded-full text-[12px] font-medium uppercase tracking-[0.1em] bg-[#beff50] text-[#14140f]',
        },
    };

    function updateMemberships(memberships) {
        if (!memberships) return;
        Object.entries(memberships).forEach(([key, sets]) => {
            const row = document.querySelector(`[data-member-var="${key}"]`);
            if (!row) return;
            const nums = row.querySelector('.member-nums');
            if (nums) {
                nums.textContent = `L:${Number(sets.low).toFixed(2)} · M:${Number(sets.medium).toFixed(2)} · H:${Number(sets.high).toFixed(2)}`;
            }
            const bLow = row.querySelector('.member-bar-low');
            const bMed = row.querySelector('.member-bar-medium');
            const bHigh = row.querySelector('.member-bar-high');
            if (bLow) bLow.style.width = `${sets.low * 100}%`;
            if (bMed) bMed.style.width = `${sets.medium * 100}%`;
            if (bHigh) bHigh.style.width = `${sets.high * 100}%`;
        });
    }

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

            const score = Number(data.risk_score);
            outScore.textContent = score.toFixed(2);
            outBadge.textContent = data.tier_label;
            outDesc.textContent = data.tier_description;
            scoreMarker.style.left = Math.min(99, Math.max(0, score)) + '%';

            const angle = -90 + (Math.min(100, Math.max(0, score)) / 100) * 180;
            if (gaugeNeedle) gaugeNeedle.style.transform = `rotate(${angle}deg)`;

            const theme = tierThemes[data.autonomy_tier] || tierThemes[2];
            resultCard.className = theme.card;
            outBadge.className = theme.badge;

            updateMemberships(data.memberships);

            rulesCount.textContent = `${data.fired_rules.length} active`;
            rulesList.innerHTML = data.fired_rules.map(r => {
                const pct = Math.min(100, Math.max(4, Number(r.firing_strength) * 100));
                const cPill = r.consequent === 'HIGH'
                    ? 'bg-[#14140f] text-[#beff50]'
                    : (r.consequent === 'MEDIUM' ? 'bg-[#ffffff] text-[#14140f] border border-[#14140f]' : 'bg-[#beff50] text-[#14140f]');
                const barColor = r.consequent === 'LOW' ? 'bg-[#beff50]' : (r.consequent === 'MEDIUM' ? 'bg-[#6e6e64]' : 'bg-[#14140f]');
                return `
                    <li class="rounded-[18px] bg-[#f5f5eb] p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-[#14140f] leading-[1.45]"><span class="font-medium">${r.id}</span> · ${r.rule}</span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap ${cPill}">${r.consequent}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] tabular-nums text-[11px] font-medium text-[#14140f] whitespace-nowrap">&mu; = ${r.firing_strength}</span>
                            </div>
                        </div>
                        <div class="h-1.5 rounded-full bg-[#d2d2c8] overflow-hidden" aria-hidden="true">
                            <div class="h-full rounded-full ${barColor}" style="width: ${pct}%"></div>
                        </div>
                    </li>
                `;
            }).join('');
        } catch (err) {
            console.error(err);
        }
    }

    function scheduleEval() {
        clearTimeout(timer);
        timer = setTimeout(evaluate, 75);
    }

    const presetButtons = document.querySelectorAll('.preset-btn');
    const activePresetClass = ['bg-[#beff50]', 'border-[#14140f]'];
    const inactivePresetClass = ['bg-[#ffffff]', 'border-[#d2d2c8]'];

    function setActivePreset(activeBtn) {
        presetButtons.forEach(b => {
            if (b === activeBtn) {
                b.classList.remove(...inactivePresetClass);
                b.classList.add(...activePresetClass);
            } else {
                b.classList.remove(...activePresetClass);
                b.classList.add(...inactivePresetClass);
            }
        });
    }

    [ic, im, ds, ar].forEach(el => el.addEventListener('input', () => {
        setActivePreset(null);
        scheduleEval();
    }));

    presetButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            ic.value = btn.dataset.ic;
            im.value = btn.dataset.im;
            ds.value = btn.dataset.ds;
            ar.value = btn.dataset.ar;
            setActivePreset(btn);
            evaluate();
        });
    });
});
</script>
@endpush
