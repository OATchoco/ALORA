@extends('layouts.app')

@section('title', (auth()->user()->isHrAdmin() ? 'HR Dashboard' : 'Team Dashboard').' — ALORA')
@section('heading', auth()->user()->isHrAdmin() ? 'HR Dashboard' : 'Team Dashboard')
@section('subheading', auth()->user()->isHrAdmin()
    ? 'What needs your decision, and what ALORA has done.'
    : 'Requests from your team that need your decision, and your own records.')

@section('content')
<div class="space-y-10">
    @if(auth()->user()->isHrAdmin())
    @php
        $kpiCards = [
            ['Drafts to approve', 'pending_drafts', 'Tier 2', 'bg-[#beff50] text-[#14140f]'],
            ['High risk to review', 'hitl_escalations', 'Tier 3', 'bg-[#14140f] text-[#f5f5eb]'],
            ['Done automatically', 'auto_executed', 'Tier 1', 'bg-[#f5f5eb] text-[#14140f]'],
            ['Blocked', 'blocked', 'RBAC & policy', 'bg-[#f5f5eb] text-[#14140f]'],
        ];
    @endphp
    <section aria-label="Summary" class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach($kpiCards as [$label, $key, $tag, $surface])
            <div class="rounded-[18px] px-5 py-4 {{ $surface }}">
                <div class="text-[32px] font-medium tracking-[-0.03em] leading-none tabular-nums">{{ $kpis[$key] }}</div>
                <div class="text-[14px] font-medium mt-2">{{ $label }}</div>
                <div class="text-[12px] opacity-80">{{ $tag }}</div>
            </div>
        @endforeach
    </section>
    @endif

    <!-- Staff requests waiting for this user's decision -->
    @if($staffRequestsToReview->isNotEmpty())
        <section aria-label="Staff requests to review" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="text-[28px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">Requests to Review ({{ $staffRequestsToReview->count() }})</h2>
                <a href="{{ route('requests.index') }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">View all requests &rarr;</a>
            </div>

            @foreach($staffRequestsToReview as $staffRequest)
                <article class="rounded-[28px] bg-[#f5f5eb] border border-[#14140f] p-7 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1">
                            <h3 class="text-[20px] font-medium tracking-[-0.02em] text-[#14140f]">{{ $staffRequest->employee->full_name }} · {{ $staffRequest->typeLabel() }}</h3>
                            <p class="text-[14px] text-[#6e6e64]">{{ $staffRequest->periodLabel() }}@if($staffRequest->request_type !== 'leave') · {{ $staffRequest->detailLabel() }}@endif · {{ $staffRequest->reason }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @include('requests.status')
                            <a href="{{ route('requests.show', $staffRequest) }}" class="text-[13px] font-medium border-b border-[#14140f]">Details</a>
                        </div>
                    </div>
                    @if($staffRequest->checks)
                        <ul class="flex flex-wrap gap-2 text-[12px]">
                            @foreach($staffRequest->checks as $check)
                                <li class="px-3 py-1.5 rounded-full {{ $check['ok'] ? 'bg-[#ffffff] text-[#14140f]' : 'bg-[#14140f] text-[#beff50]' }}">{{ $check['label'] }}: {{ $check['value'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @include('requests.review')
                </article>
            @endforeach
        </section>
    @else
        <p class="rounded-[18px] bg-[#f5f5eb] px-6 py-4 text-[14px] text-[#6e6e64]">No staff requests are waiting for you.</p>
    @endif

    @if(auth()->user()->isHrAdmin())
    <!-- HITL Approval Queue -->
    <section aria-label="Waiting for approval" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-[24px] font-medium tracking-[-0.02em] text-[#14140f]">Waiting for Approval ({{ $pendingActions->count() }})</h2>
                <p class="text-[14px] text-[#6e6e64]">Nothing here has been carried out yet. Open one to see the details, then approve or reject it.</p>
            </div>
            <a href="{{ route('payroll.index') }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Go to Payroll &rarr;</a>
        </div>

        @forelse($pendingActions as $action)
            @php $isTier3 = $action->autonomy_tier === 3; @endphp
            <details class="group rounded-[28px] bg-[#f5f5eb]" @if($loop->first) open @endif>
                <summary class="list-none cursor-pointer px-7 py-5 flex items-center justify-between gap-4 rounded-[28px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                    <div class="space-y-2 min-w-0">
                        <h3 class="text-[18px] font-medium tracking-[-0.02em] leading-[1.25] text-[#14140f]">{{ $action->title }}</h3>
                        <div class="flex flex-wrap items-center gap-2 text-[12px] text-[#6e6e64]">
                            <span class="px-3 py-0.5 rounded-full font-medium whitespace-nowrap {{ $isTier3 ? 'bg-[#14140f] text-[#beff50]' : 'bg-[#ffffff] text-[#14140f] border border-[#14140f]' }}">{{ $action->tier_label }}</span>
                            <span class="tabular-nums">Risk {{ number_format((float) $action->risk_score, 2) }}/100 · Action #{{ $action->id }} · Requested by {{ $action->requestedBy->name }}</span>
                        </div>
                    </div>
                    <span class="shrink-0 text-[13px] font-medium text-[#14140f] border-b border-[#14140f] group-open:hidden">Open</span>
                    <span class="shrink-0 text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hidden group-open:inline">Close</span>
                </summary>
                <div class="px-7 pb-7 space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <p class="max-w-3xl text-[14px] text-[#6e6e64] leading-[1.5]">{{ $action->summary }}</p>
                    <a href="{{ route('actions.show', $action) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] whitespace-nowrap">Full details</a>
                </div>

                <!-- Draft Preview Table -->
                @if($action->action_type === 'payroll_draft' && $action->payrollDrafts->isNotEmpty())
                    <div class="overflow-x-auto rounded-[18px] bg-[#ffffff] border border-[#d2d2c8]">
                        @include('dashboard.partials.payroll-table', ['drafts' => $action->payrollDrafts])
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
                            <span class="text-[13px] font-normal text-[#d2d2c8]">Total net pay (draft only, nothing is paid)</span>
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
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-5 border-t border-[#d2d2c8]">
                        <form method="POST" action="{{ route('actions.approve', $action) }}" class="space-y-2">
                            @csrf
                            <label for="approve-note-{{ $action->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Approval Note (Optional)</label>
                            <div class="flex gap-2.5">
                                <input id="approve-note-{{ $action->id }}" type="text" name="review_comment" placeholder="Verified figures & policy compliance..."
                                       class="flex-1 min-w-0 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                                <button type="submit"
                                        class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                                    {{ $action->action_type === 'payroll_draft' ? 'Approve and Export' : 'Approve' }}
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
                </div>
            </details>
        @empty
            <div class="rounded-[28px] bg-[#f5f5eb] p-10 text-center space-y-2">
                <div class="text-[18px] font-medium text-[#14140f]">Nothing is waiting for approval</div>
                <p class="text-[14px] text-[#6e6e64]">New drafts from ALORA, payroll and attendance checks appear here.</p>
            </div>
        @endforelse
    </section>

    <!-- Recently Executed & Reviewed Actions -->
    <section aria-label="Recent processed actions" class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-[22px] font-medium tracking-[-0.02em] text-[#14140f]">Recent Actions</h2>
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
                        <td class="px-3.5 py-4 min-w-[220px]">
                            <div class="font-medium text-[#14140f]">{{ $item->title }}</div>
                            <div class="text-[12px] text-[#6e6e64] mt-0.5">#{{ $item->id }} · {{ $item->updated_at->diffForHumans() }}</div>
                        </td>
                        <td class="px-3.5 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] tabular-nums whitespace-nowrap {{ $item->autonomy_tier === 1 ? 'bg-[#beff50] text-[#14140f]' : ($item->autonomy_tier === 2 ? 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]' : 'bg-[#14140f] text-[#beff50]') }}">
                                T{{ $item->autonomy_tier }} · {{ number_format((float) $item->risk_score, 1) }}
                            </span>
                        </td>
                        <td class="px-3.5 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $item->status === 'rejected' ? 'bg-[#14140f] text-[#f5f5eb]' : 'bg-[#f5f5eb] text-[#14140f]' }}">
                                {{ str_replace('_', ' ', ucfirst($item->status)) }}
                            </span>
                        </td>
                        <td class="px-3.5 py-4 text-[#14140f] whitespace-nowrap">{{ $item->reviewedBy->name ?? 'System' }}</td>
                        <td class="px-3.5 py-4 text-[#6e6e64] max-w-[160px] truncate">{{ $item->review_comment }}</td>
                        <td class="px-3.5 py-4 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('actions.show', $item) }}" class="px-3 py-1 rounded-full bg-[#f5f5eb] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] text-[12px] font-medium text-[#14140f] transition-colors">View</a>
                            @if($item->canRollBack())
                                <form method="POST" action="{{ route('actions.rollback', $item) }}" onsubmit="return confirm('Roll back Action #{{ $item->id }}? The roster and leave balance return to how they were before it.');" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-full bg-[#beff50] hover:bg-[#b2f542] text-[12px] font-medium text-[#14140f] cursor-pointer">Rollback</button>
                                </form>
                            @endif
                                <form method="POST" action="{{ route('actions.destroy', $item) }}" onsubmit="return confirm('Remove Action #{{ $item->id }} from history?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[12px] font-medium text-[#6e6e64] hover:text-[#14140f] border-b border-transparent hover:border-[#14140f] cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    @if(!empty($personal['employee']))
        <!-- Own records, closed by default for HR Admin because approvals come first -->
        <details class="group border-t border-[#d2d2c8] pt-6" @if(auth()->user()->isManager()) open @endif>
            <summary class="list-none cursor-pointer flex items-center justify-between gap-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                <h2 class="text-[24px] font-medium tracking-[-0.02em] text-[#14140f]">My Own Pay, Leave &amp; Shifts</h2>
                <span class="text-[13px] font-medium border-b border-[#14140f] group-open:hidden">Show</span>
                <span class="text-[13px] font-medium border-b border-[#14140f] hidden group-open:inline">Hide</span>
            </summary>
            <div class="pt-6 space-y-6">@include('dashboard.partials.personal-overview', $personal)</div>
        </details>
    @endif
</div>
@endsection
