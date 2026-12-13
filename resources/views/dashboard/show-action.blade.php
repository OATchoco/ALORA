@extends('layouts.app')

@section('title', 'Action #'.$action->id.' — HITL Record — ALORA')
@section('eyebrow', 'HR GOVERNANCE · ACTION REQUEST DETAIL')
@section('heading', $action->title)
@section('subheading', 'Action #'.$action->id.' · '.$action->tier_label.' · Risk Score '.number_format((float) $action->risk_score, 2).'/100')

@section('content')
@php
    $isTier3 = $action->autonomy_tier === 3;
    $tierSurface = match($action->autonomy_tier) {
        1 => 'bg-[#beff50] text-[#14140f]',
        3 => 'bg-[#30302a] text-[#f5f5eb]',
        default => 'bg-[#f5f5eb] text-[#14140f]',
    };
    $showPayrollTable = !($action->action_type === 'payroll_draft' && !auth()->user()->isHrAdmin());
@endphp

<div class="space-y-8 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('dashboard') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70">
            &larr; Back to HR Dashboard
        </a>
        <span class="px-3.5 py-1 rounded-full bg-[#f5f5eb] border border-[#d2d2c8] text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">
            Status: {{ str_replace('_', ' ', $action->status) }}
        </span>
    </div>

    <!-- Autonomy Summary Surface -->
    <section class="rounded-[28px] p-7 sm:p-9 space-y-5 {{ $tierSurface }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="px-3.5 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] {{ $isTier3 ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#14140f] text-[#beff50]' }}">
                {{ $action->tier_label }}
            </span>
            <span class="text-[28px] font-medium tabular-nums">Risk {{ number_format((float) $action->risk_score, 2) }}/100</span>
        </div>
        <p class="text-[15px] leading-[1.55] opacity-90">{{ $action->summary }}</p>
        <div class="grid sm:grid-cols-3 gap-3 pt-4 border-t {{ $isTier3 ? 'border-[#6e6e64]/40' : 'border-[#14140f]/15' }} text-[13px]">
            <div>
                <div class="text-[10px] uppercase tracking-[0.1em] opacity-70">Requested By</div>
                <div class="font-medium mt-0.5">{{ $action->requestedBy->name }}</div>
            </div>
            <div>
                <div class="text-[10px] uppercase tracking-[0.1em] opacity-70">Reviewed By</div>
                <div class="font-medium mt-0.5">{{ $action->reviewedBy->name ?? 'Pending Review' }}</div>
            </div>
            <div>
                <div class="text-[10px] uppercase tracking-[0.1em] opacity-70">Review Comment</div>
                <div class="font-medium mt-0.5">{{ $action->review_comment ?: '—' }}</div>
            </div>
        </div>
    </section>

    <!-- Payload Preview -->
    @if(!empty($action->payload['rows']))
        @if($showPayrollTable)
            <section class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
                <div class="px-6 py-4 bg-[#f5f5eb] border-b border-[#d2d2c8]">
                    <h2 class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Action Draft Payload</h2>
                </div>
                <div class="overflow-x-auto">
                    @if($action->action_type === 'payroll_draft' && $action->payrollDrafts->isNotEmpty())
                        <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                            <thead class="bg-[#ffffff]">
                            <tr>
                                <th class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Code</th>
                                <th class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Employee</th>
                                <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Base (RM)</th>
                                <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Allow + Encash</th>
                                <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">EPF (11%)</th>
                                <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">SOCSO (RM)</th>
                                <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Late Ded. (RM)</th>
                                <th class="px-4 py-3 text-right text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Net Draft (RM)</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-[#d2d2c8]">
                            @foreach($action->payrollDrafts as $draft)
                                @php $lateDed = (float) $draft->late_deduction_rm; @endphp
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums font-medium">{{ $draft->employee->employee_code }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $draft->employee->full_name }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums">RM {{ number_format((float) $draft->base_salary_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums">RM {{ number_format((float) $draft->allowance_rm + (float) $draft->leave_encashment_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-[#6e6e64]">-RM {{ number_format((float) $draft->epf_deduction_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-[#6e6e64]">-RM {{ number_format((float) $draft->socso_deduction_rm, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums {{ $lateDed > 0 ? 'font-medium text-[#14140f]' : 'text-[#6e6e64]' }}">
                                        {{ $lateDed > 0 ? '-RM '.number_format($lateDed, 2) : 'RM 0.00' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums font-medium">RM {{ number_format((float) $draft->net_salary_rm, 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @else
                        <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                            <thead class="bg-[#ffffff]">
                            <tr>
                                @foreach($action->payload['headers'] ?? [] as $h)
                                    <th class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $h }}</th>
                                @endforeach
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-[#d2d2c8]">
                            @foreach($action->payload['rows'] as $row)
                                <tr>
                                    @foreach($row as $cell)
                                        <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </section>
        @else
            <div class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] p-7">
                <span class="px-3 py-1 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em]">RBAC Protected</span>
                <p class="text-[14px] text-[#d2d2c8] mt-3">Payroll draft line items are restricted to HR Admin clearance.</p>
            </div>
        @endif
    @endif

    <!-- Mamdani Fuzzy Trace -->
    <section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-5">
        <h2 class="text-[20px] font-medium text-[#14140f]">Mamdani Fuzzy Inputs &amp; Fired Rules</h2>
        @if(!empty($action->fuzzy_inputs))
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($action->fuzzy_inputs as $k => $v)
                    <div class="rounded-[14px] bg-[#ffffff] p-4">
                        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ str_replace('_', ' ', $k) }}</div>
                        <div class="text-[20px] font-medium tabular-nums text-[#14140f] mt-1">{{ $v }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        <ul class="space-y-2.5 text-[13px]">
            @foreach($action->fuzzy_trace ?? [] as $rule)
                @php $pct = min(100, max(4, (float) $rule['firing_strength'] * 100)); @endphp
                <li class="rounded-[14px] bg-[#ffffff] p-4 space-y-2">
                    <div class="flex justify-between gap-3">
                        <span class="text-[#14140f]"><span class="font-medium">{{ $rule['id'] }}</span> · {{ $rule['rule'] }}</span>
                        <span class="tabular-nums font-medium whitespace-nowrap">&mu; = {{ $rule['firing_strength'] }}</span>
                    </div>
                    <div class="h-1.5 rounded-full bg-[#d2d2c8] overflow-hidden">
                        <div class="h-full rounded-full {{ ($rule['consequent'] ?? '') === 'LOW' ? 'bg-[#beff50]' : 'bg-[#14140f]' }}" style="width: {{ $pct }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
