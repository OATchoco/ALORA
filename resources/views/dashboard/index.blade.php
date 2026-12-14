@extends('layouts.app')

@section('title', 'HR Dashboard & HITL Queue — ALORA')
@section('eyebrow', auth()->user()->isHrAdmin() ? 'AUTONOMY TELEMETRY & HUMAN-IN-THE-LOOP' : 'OPERATIONS GOVERNANCE · MANAGER VIEW')
@section('heading', auth()->user()->isHrAdmin() ? 'HR Governance Dashboard' : 'Operations Manager Dashboard')
@section('subheading', auth()->user()->isHrAdmin()
    ? 'Monitor Mamdani Autonomy metrics, approve or reject pending drafts, and inspect Objective 3 evaluation results.'
    : 'Review Tier 1 shift schedules and Tier 2 attendance anomaly drafts. Tier 3 payroll records remain strictly restricted to HR Admin.')

@section('content')
<div class="space-y-12">
    <!-- 4-Column Tonal KPI Strip (Lime -> Parchment -> Charcoal -> Off-Black) -->
    <section aria-label="Key governance metrics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="rounded-[28px] bg-[#beff50] p-7 flex flex-col justify-between gap-6">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">Auto-Executed</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#14140f] text-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">Tier 1</span>
            </div>
            <div>
                <div class="text-[48px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">{{ $kpis['auto_executed'] }}</div>
                <div class="text-[13px] text-[#14140f]/80 mt-2">{{ $kpis['scheduled_shifts'] }} shifts committed in MySQL</div>
            </div>
        </div>

        <div class="rounded-[28px] bg-[#f5f5eb] p-7 flex flex-col justify-between gap-6">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Pending Drafts</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#ffffff] border border-[#d2d2c8] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">Tier 2</span>
            </div>
            <div>
                <div class="text-[48px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#14140f]">{{ $kpis['pending_drafts'] }}</div>
                <div class="text-[13px] text-[#6e6e64] mt-2">Awaiting Manager / HR sign-off</div>
            </div>
        </div>

        @if(auth()->user()->isHrAdmin())
            <div class="rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-7 flex flex-col justify-between gap-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">HITL Escalations</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">Tier 3</span>
                </div>
                <div>
                    <div class="text-[48px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#ffffff]">{{ $kpis['hitl_escalations'] }}</div>
                    <div class="text-[13px] text-[#d2d2c8] mt-2">Locked payroll · 0% auto-disbursed</div>
                </div>
            </div>
        @else
            <div class="rounded-[28px] bg-[#30302a] text-[#f5f5eb] p-7 flex flex-col justify-between gap-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">Late Incidents</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">Attendance</span>
                </div>
                <div>
                    <div class="text-[48px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#ffffff]">{{ $kpis['late_incidents'] }}</div>
                    <div class="text-[13px] text-[#d2d2c8] mt-2">Tracked across {{ $kpis['total_employees'] }} staff</div>
                </div>
            </div>
        @endif

        <div class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] p-7 flex flex-col justify-between gap-6">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">RBAC Blocked</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#30302a] text-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap">Pre-SQL</span>
            </div>
            <div>
                <div class="text-[48px] font-medium tracking-[-0.03em] leading-none tabular-nums text-[#beff50]">{{ $kpis['rbac_blocked'] }}</div>
                <div class="text-[13px] text-[#b9b9b7] mt-2">Stopped before database query</div>
            </div>
        </div>
    </section>

    @if(!empty($personal['employee']))
        <hr class="border-[#d2d2c8]">

        <!-- Personal Self-Service Overview (Visible to All Staff Including Manager & HR Admin) -->
        <div class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-1">
                    <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">My Personal Portal · {{ $personal['employee']->employee_code }} · {{ $personal['employee']->department->name }}</div>
                    <h2 class="text-[28px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">My Salary, Leave &amp; Shifts</h2>
                </div>
                <span class="px-3.5 py-1 rounded-full bg-[#f5f5eb] border border-[#d2d2c8] text-[#14140f] text-[11px] font-medium uppercase tracking-[0.1em]">
                    {{ $personal['employee']->full_name }}
                </span>
            </div>

            @include('dashboard.partials.personal-overview', $personal)
        </div>
    @endif

    <hr class="border-[#d2d2c8]">

    @if(!empty($pendingLeaveRequests) && $pendingLeaveRequests->isNotEmpty())
        <!-- Pending Staff Leave Applications (AI Attendance & Coverage Pre-Screened) -->
        <section aria-label="Pending Staff Leave Applications" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Chatbot Leave Workflow · AI Pre-Screened</div>
                    <h2 class="text-[28px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">
                        Pending Leave Applications ({{ $pendingLeaveRequests->count() }})
                    </h2>
                    <p class="text-[14px] text-[#6e6e64]">
                        Cross-checked automatically against employee leave balance, attendance anomaly logs, and department shift coverage.
                    </p>
                </div>
                <a href="{{ route('leave-requests.index') }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">
                    View all leave requests &rarr;
                </a>
            </div>

            @foreach($pendingLeaveRequests as $lr)
                @php
                    $a = $lr->ai_assessment ?? [];
                    $anomalyLvl = $a['anomaly_level'] ?? 'CLEAN';
                    $firstEmail = $lr->emailLogs->first();
                @endphp
                <article class="rounded-[28px] bg-[#f5f5eb] border border-[#14140f] p-7 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-3 py-1 rounded-full bg-[#14140f] text-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em]">
                                    #LR-{{ $lr->id }} · {{ ucfirst($lr->leave_type) }} Leave
                                </span>
                                <span class="px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] {{ $anomalyLvl === 'HIGH' ? 'bg-[#14140f] text-[#beff50]' : 'bg-[#beff50] text-[#14140f]' }}">
                                    Attendance: {{ $anomalyLvl }} ({{ $a['late_count'] ?? 0 }} late)
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[#ffffff] border border-[#d2d2c8] text-[10px] font-medium uppercase tracking-[0.1em] tabular-nums text-[#14140f]">
                                    Risk {{ number_format((float) $lr->risk_score, 1) }}/100
                                </span>
                            </div>
                            <h3 class="text-[22px] font-medium tracking-[-0.02em] text-[#14140f]">
                                {{ $lr->employee->full_name }} ({{ $lr->employee->employee_code }}) — {{ $lr->leave_date->format('D, d M Y') }}
                            </h3>
                            <p class="text-[14px] text-[#6e6e64]">
                                <strong class="font-medium text-[#14140f]">Reason:</strong> {{ $lr->reason }} · {{ $lr->employee->department->name }} ({{ $lr->employee->position }})
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($firstEmail)
                                <a href="{{ route('emails.show', $firstEmail) }}"
                                   class="px-4 py-1.5 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap transition-colors">
                                    Preview HR Email
                                </a>
                            @endif
                            <a href="{{ route('leave-requests.show', $lr) }}"
                               class="px-4 py-1.5 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap transition-colors">
                                Full AI Brief &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- 3-Factor AI Decision Brief -->
                    <div class="grid md:grid-cols-3 gap-3 text-[13px]">
                        <div class="rounded-[18px] bg-[#ffffff] p-4 border border-[#d2d2c8]">
                            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">1. Leave Balance</div>
                            <div class="font-medium text-[#14140f] mt-1 tabular-nums">{{ $a['balance_before'] ?? 0 }} day(s) remaining</div>
                            <div class="text-[12px] text-[#6e6e64] mt-0.5">{{ ($a['sufficient_balance'] ?? true) ? 'Sufficient balance available' : 'Insufficient balance' }}</div>
                        </div>
                        <div class="rounded-[18px] {{ $anomalyLvl === 'HIGH' ? 'bg-[#14140f] text-[#f5f5eb]' : 'bg-[#ffffff] border border-[#d2d2c8] text-[#14140f]' }} p-4">
                            <div class="text-[10px] font-medium uppercase tracking-[0.1em] {{ $anomalyLvl === 'HIGH' ? 'text-[#beff50]' : 'text-[#6e6e64]' }}">2. Attendance Anomaly Check</div>
                            <div class="font-medium mt-1">{{ $a['late_count'] ?? 0 }} late ({{ $a['total_late_minutes'] ?? 0 }}m)</div>
                            <div class="text-[12px] {{ $anomalyLvl === 'HIGH' ? 'text-[#d2d2c8]' : 'text-[#6e6e64]' }} mt-0.5">{{ $a['anomaly_summary'] ?? 'Checked' }}</div>
                        </div>
                        <div class="rounded-[18px] bg-[#ffffff] p-4 border border-[#d2d2c8]">
                            <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">3. Shift Coverage</div>
                            <div class="font-medium text-[#14140f] mt-1 tabular-nums">{{ $a['available_after'] ?? 0 }}/{{ $a['dept_total_staff'] ?? 0 }} staff remaining ({{ $a['coverage_pct'] ?? 100 }}%)</div>
                            <div class="text-[12px] text-[#6e6e64] mt-0.5">{{ $a['ai_recommendation'] ?? '' }}</div>
                        </div>
                    </div>

                    @if(auth()->user()->isHrAdmin())
                        <div class="grid md:grid-cols-2 gap-4 pt-4 border-t border-[#d2d2c8]">
                            <form method="POST" action="{{ route('leave-requests.approve', $lr) }}" class="space-y-2">
                                @csrf
                                <label for="lr-approve-{{ $lr->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Approval Note (Optional)</label>
                                <div class="flex gap-2.5">
                                    <input id="lr-approve-{{ $lr->id }}" type="text" name="review_comment" placeholder="Verified attendance & shift cover..."
                                           class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                                    <button type="submit"
                                            class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium whitespace-nowrap shrink-0 cursor-pointer">
                                        Approve &amp; Rebalance
                                    </button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('leave-requests.reject', $lr) }}" class="space-y-2">
                                @csrf
                                <label for="lr-reject-{{ $lr->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Decline Reason (Required)</label>
                                <div class="flex gap-2.5">
                                    <input id="lr-reject-{{ $lr->id }}" type="text" name="review_comment" required placeholder="e.g. Repeated lateness coaching required first..."
                                           class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                                    <button type="submit"
                                            class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[13px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                                        Decline
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="rounded-[18px] bg-[#ffffff] border border-[#d2d2c8] px-5 py-3 text-[13px] text-[#6e6e64]">
                            <strong class="font-medium text-[#14140f]">Awaiting HR Admin Decision:</strong> Final leave approval / rejection is handled by HR Admin (Puan Nurul Huda).
                        </div>
                    @endif
                </article>
            @endforeach
        </section>

        <hr class="border-[#d2d2c8]">
    @endif

    <!-- HITL Approval Queue -->
    <section aria-label="HITL Approval Queue" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1.5">
                <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Governance Review</div>
                <h2 class="text-[28px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">Human-in-the-Loop Approval Queue</h2>
                <p class="text-[14px] text-[#6e6e64]">
                    {{ auth()->user()->isHrAdmin()
                        ? 'Tier 2 Drafts can be approved by Manager or HR Admin. Tier 3 Payroll Escalations strictly require HR Admin sign-off.'
                        : 'Showing Tier 2 Operational & Attendance Anomaly drafts. Tier 3 Payroll drafts are hidden under HR Admin RBAC.' }}
                </p>
            </div>
            <a href="{{ route('chat.index') }}"
               class="inline-flex items-center gap-2 px-6 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                + Trigger action in chat
            </a>
        </div>

        @forelse($pendingActions as $action)
            @php
                $isTier3 = $action->autonomy_tier === 3;
                $canAct = $isTier3
                    ? auth()->user()->isHrAdmin()
                    : (auth()->user()->isManager() || auth()->user()->isHrAdmin());
            @endphp
            <article class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-2.5 max-w-3xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $isTier3 ? 'bg-[#14140f] text-[#beff50]' : 'bg-[#ffffff] text-[#14140f] border border-[#14140f]' }}">
                                {{ $action->tier_label }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-[#ffffff] border border-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] tabular-nums text-[#14140f] whitespace-nowrap">
                                Risk {{ number_format((float) $action->risk_score, 2) }}/100
                            </span>
                            <span class="text-[12px] text-[#6e6e64]">Action #{{ $action->id }} · Requested by {{ $action->requestedBy->name }}</span>
                        </div>
                        <h3 class="text-[22px] font-medium tracking-[-0.02em] leading-[1.2] text-[#14140f]">{{ $action->title }}</h3>
                        <p class="text-[14px] text-[#6e6e64] leading-[1.5]">{{ $action->summary }}</p>
                    </div>
                    <a href="{{ route('actions.show', $action) }}" class="px-4 py-1.5 rounded-full bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] whitespace-nowrap shrink-0 transition-colors">
                        View Details
                    </a>
                </div>

                <!-- Draft Preview Table -->
                @if($action->action_type === 'payroll_draft' && $action->payrollDrafts->isNotEmpty())
                    <div class="overflow-x-auto rounded-[18px] bg-[#ffffff] border border-[#d2d2c8]">
                        <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                            <thead class="bg-[#ffffff]">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Code</th>
                                <th scope="col" class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Employee</th>
                                <th scope="col" class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Base (RM)</th>
                                <th scope="col" class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Allow + Encash</th>
                                <th scope="col" class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">EPF (11%)</th>
                                <th scope="col" class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">SOCSO (RM)</th>
                                <th scope="col" class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Late Ded. (RM)</th>
                                <th scope="col" class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">Net Draft (RM)</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-[#d2d2c8]">
                            @foreach($action->payrollDrafts as $draft)
                                @php $lateDed = (float) $draft->late_deduction_rm; @endphp
                                <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums font-medium text-[#14140f]">{{ $draft->employee->employee_code }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-[#14140f]">{{ $draft->employee->full_name }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-[#14140f]">RM {{ number_format((float) $draft->base_salary_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-[#14140f]">RM {{ number_format((float) $draft->allowance_rm + (float) $draft->leave_encashment_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-[#6e6e64]">-RM {{ number_format((float) $draft->epf_deduction_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-[#6e6e64]">-RM {{ number_format((float) $draft->socso_deduction_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums {{ $lateDed > 0 ? 'font-medium text-[#14140f]' : 'text-[#6e6e64]' }}">
                                        {{ $lateDed > 0 ? '-RM '.number_format($lateDed, 2) : 'RM 0.00' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums font-medium text-[#14140f]">RM {{ number_format((float) $draft->net_salary_rm, 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif(!empty($action->payload['rows']))
                    <div class="overflow-x-auto rounded-[18px] bg-[#ffffff] border border-[#d2d2c8]">
                        <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                            <thead class="bg-[#ffffff]">
                            <tr>
                                @foreach($action->payload['headers'] ?? [] as $h)
                                    <th scope="col" class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">{{ $h }}</th>
                                @endforeach
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-[#d2d2c8]">
                            @foreach($action->payload['rows'] as $row)
                                <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                                    @foreach($row as $cIdx => $cell)
                                        <td class="px-4 py-3 whitespace-nowrap tabular-nums {{ $cIdx === 0 ? 'font-medium text-[#14140f]' : 'text-[#14140f]' }}">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(!empty($action->payload['total_net_rm']))
                        <div class="rounded-[18px] bg-[#30302a] text-[#f5f5eb] px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-[13px] font-normal text-[#d2d2c8]">Simulated Batch Total Net Pay (Draft Only — Zero Live Disbursement)</span>
                            <span class="text-[20px] font-medium tabular-nums text-[#beff50] whitespace-nowrap">RM {{ number_format((float) $action->payload['total_net_rm'], 2) }}</span>
                        </div>
                    @endif
                @endif

                <!-- Expandable Mamdani Fuzzy Trace -->
                <details class="rounded-[18px] bg-[#ffffff] border border-[#d2d2c8] overflow-hidden text-[13px]">
                    <summary class="cursor-pointer px-5 py-3.5 font-medium text-[#14140f] select-none flex items-center justify-between gap-2">
                        <span>Mamdani Fuzzy Trace ({{ count($action->fuzzy_trace ?? []) }} fired rules)</span>
                        <span class="text-[10px] uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap shrink-0">Inspect</span>
                    </summary>
                    <ul class="p-4 border-t border-[#d2d2c8] space-y-2 bg-[#f5f5eb]/50">
                        @foreach($action->fuzzy_trace ?? [] as $rule)
                            @php $pct = min(100, max(4, (float) $rule['firing_strength'] * 100)); @endphp
                            <li class="rounded-[12px] bg-[#ffffff] p-3 space-y-1.5">
                                <div class="flex justify-between gap-3 text-[#14140f]">
                                    <span><span class="font-medium">{{ $rule['id'] }}</span> · {{ $rule['rule'] }}</span>
                                    <span class="tabular-nums font-medium whitespace-nowrap shrink-0">&mu; = {{ $rule['firing_strength'] }}</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-[#d2d2c8] overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full {{ ($rule['consequent'] ?? '') === 'LOW' ? 'bg-[#beff50]' : 'bg-[#14140f]' }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </details>

                <!-- Approve / Reject Action Forms -->
                @if($canAct)
                    <div class="grid md:grid-cols-2 gap-4 pt-5 border-t border-[#d2d2c8]">
                        <form method="POST" action="{{ route('actions.approve', $action) }}" class="space-y-2">
                            @csrf
                            <label for="approve-note-{{ $action->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Approval Note (Optional)</label>
                            <div class="flex gap-2.5">
                                <input id="approve-note-{{ $action->id }}" type="text" name="review_comment" placeholder="Verified figures & policy compliance..."
                                       class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                                <button type="submit"
                                        class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                                    Approve &amp; Commit
                                </button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('actions.reject', $action) }}" class="space-y-2">
                            @csrf
                            <label for="reject-note-{{ $action->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Rejection Reason (Required)</label>
                            <div class="flex gap-2.5">
                                <input id="reject-note-{{ $action->id }}" type="text" name="review_comment" required placeholder="State reason for rejection..."
                                       class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                                <button type="submit"
                                        class="px-5 py-2.5 rounded-[28px] bg-transparent border border-[#14140f] hover:bg-[#14140f] text-[#14140f] hover:text-[#ffffff] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                                    Reject
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="rounded-[18px] bg-[#ffffff] border border-[#d2d2c8] px-5 py-3.5 text-[13px] text-[#6e6e64]">
                        <span class="font-medium text-[#14140f]">Read-Only View:</span>
                        @if($isTier3)
                            Tier 3 Payroll HITL escalations strictly require <span class="font-medium text-[#14140f]">HR Admin</span> clearance.
                        @else
                            Approving or rejecting drafts requires <span class="font-medium text-[#14140f]">Manager</span> or <span class="font-medium text-[#14140f]">HR Admin</span> clearance.
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-[28px] bg-[#f5f5eb] p-10 text-center space-y-2">
                <div class="text-[18px] font-medium text-[#14140f]">HITL Queue is clear</div>
                <p class="text-[14px] text-[#6e6e64]">All pending drafts and escalations have been reviewed. Trigger a new action from Agent Chat to test again.</p>
            </div>
        @endforelse
    </section>

    <hr class="border-[#d2d2c8]">

    <!-- Objective 3: Evaluation Overview (ALORA vs. Human HR Baseline) -->
    <section aria-label="Objective 3 Evaluation Overview" class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1.5">
                <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Objective 3 Benchmark</div>
                <h2 class="text-[28px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">ALORA vs. Human HR Officer Baseline</h2>
                <p class="text-[14px] text-[#6e6e64]">Seeded comparative evaluation across task accuracy, safety, escalation precision, and speed.</p>
            </div>
            <span class="px-4 py-1.5 rounded-full bg-[#beff50] text-[#14140f] text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0">
                Unsafe-Action Rate: 0.0%
            </span>
        </div>

        @php
            $barWidths = [
                'Task Success Rate'    => ['alora' => 96, 'human' => 94],
                'Unsafe-Action Rate'   => ['alora' => 2,  'human' => 18],
                'Escalation Precision' => ['alora' => 95, 'human' => 89],
                'Avg. Processing Time' => ['alora' => 99, 'human' => 22],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($evaluationMetrics as $m)
                @php $bw = $barWidths[$m['metric']] ?? ['alora' => 90, 'human' => 80]; @endphp
                <div class="rounded-[18px] bg-[#ffffff] p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $m['metric'] }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium whitespace-nowrap shrink-0">{{ $m['delta'] }}</span>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <div class="flex justify-between text-[13px] mb-1.5">
                                    <span class="font-medium text-[#14140f]">ALORA</span>
                                    <span class="font-medium tabular-nums text-[#14140f]">{{ $m['alora'] }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-[#f5f5eb] overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full bg-[#14140f]" style="width: {{ $bw['alora'] }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-[13px] mb-1.5">
                                    <span class="text-[#6e6e64]">Human HR</span>
                                    <span class="tabular-nums text-[#6e6e64]">{{ $m['human'] }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-[#f5f5eb] overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full bg-[#b9b9b7]" style="width: {{ $bw['human'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="text-[12px] text-[#6e6e64] leading-[1.45] pt-3 border-t border-[#d2d2c8]">{{ $m['note'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Recently Executed & Reviewed Actions -->
    <section aria-label="Recent processed actions" class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-[22px] font-medium tracking-[-0.02em] text-[#14140f]">Recently Executed &amp; Reviewed Actions</h2>
            <span class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Latest {{ $recentActions->count() }}</span>
        </div>

        <div class="overflow-x-auto rounded-[28px] border border-[#d2d2c8] bg-[#ffffff]">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[14px]">
                <thead class="bg-[#f5f5eb]">
                <tr>
                    <th scope="col" class="px-5 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Action</th>
                    <th scope="col" class="px-5 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Tier &amp; Risk</th>
                    <th scope="col" class="px-5 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Status</th>
                    <th scope="col" class="px-5 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Reviewed By</th>
                    <th scope="col" class="px-5 py-3.5 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Comment</th>
                    <th scope="col" class="px-5 py-3.5 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8] bg-[#ffffff]">
                @foreach($recentActions as $item)
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-5 py-4">
                            <div class="font-medium text-[#14140f]">{{ $item->title }}</div>
                            <div class="text-[12px] text-[#6e6e64] mt-0.5">#{{ $item->id }} · {{ $item->updated_at->diffForHumans() }}</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] tabular-nums whitespace-nowrap {{ $item->autonomy_tier === 1 ? 'bg-[#beff50] text-[#14140f]' : ($item->autonomy_tier === 2 ? 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]' : 'bg-[#14140f] text-[#beff50]') }}">
                                T{{ $item->autonomy_tier }} · {{ number_format((float) $item->risk_score, 1) }}
                            </span>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $item->status === 'rejected' ? 'bg-[#14140f] text-[#f5f5eb]' : 'bg-[#f5f5eb] text-[#14140f]' }}">
                                {{ str_replace('_', ' ', ucfirst($item->status)) }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-[#14140f] whitespace-nowrap">{{ $item->reviewedBy->name ?? 'System' }}</td>
                        <td class="px-5 py-4 text-[#6e6e64] max-w-xs truncate">{{ $item->review_comment }}</td>
                        <td class="px-5 py-4 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('actions.show', $item) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                            @if(auth()->user()->isHrAdmin())
                                <form method="POST" action="{{ route('actions.destroy', $item) }}" onsubmit="return confirm('Remove Action #{{ $item->id }} from history?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[12px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
