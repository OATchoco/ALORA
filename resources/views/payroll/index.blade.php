@extends('layouts.app')

@section('title', 'Payroll — ALORA')
@section('heading', 'Payroll')
@section('subheading', 'Make a monthly payroll draft, then check and approve it. ALORA never pays anyone.')

@section('content')
@php $th = 'px-4 py-3.5 text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap'; @endphp
<div class="space-y-8">
    <form method="POST" action="{{ route('payroll.draft') }}" onsubmit="return confirm('Generate the payroll draft for ' + this.month.value + '? Nothing is paid, and it waits for approval.');" class="rounded-[28px] bg-[#f5f5eb] p-6 flex flex-wrap items-end gap-4">
        @csrf
        <div>
            <label for="payroll-month" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1">Pay Period</label>
            <input id="payroll-month" name="month" type="month" required value="{{ old('month', now()->format('Y-m')) }}" max="{{ now()->format('Y-m') }}" class="rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3 py-2 text-[14px] focus:border-[#14140f] focus:outline-none">
        </div>
        <button type="submit" class="px-6 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap cursor-pointer">Generate Payroll Draft</button>
    </form>

    <section aria-label="Payroll drafts" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#f5f5eb]">
                <tr>
                    <th scope="col" class="{{ $th }} text-left">Pay Period</th>
                    <th scope="col" class="{{ $th }} text-right">Employees</th>
                    <th scope="col" class="{{ $th }} text-right">Total Net (RM)</th>
                    <th scope="col" class="{{ $th }} text-left">Status</th>
                    <th scope="col" class="{{ $th }} text-left">Reviewed By</th>
                    <th scope="col" class="{{ $th }} text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8]">
                @forelse($batches as $batch)
                    @php $isPending = in_array($batch->status, \App\Models\ActionRequest::PENDING_STATUSES, true); @endphp
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 font-medium tabular-nums whitespace-nowrap">{{ $batch->payload['pay_period'] ?? $batch->title }}</td>
                        <td class="px-4 py-4 text-right tabular-nums">{{ $batch->payroll_drafts_count }}</td>
                        <td class="px-4 py-4 text-right tabular-nums">{{ isset($batch->payload['total_net_rm']) ? number_format((float) $batch->payload['total_net_rm'], 2) : '—' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-[12px] font-medium {{ $isPending ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#14140f]' }}">{{ $isPending ? 'Waiting for approval' : ucfirst(str_replace('_', ' ', $batch->status)) }}</span>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">{{ $batch->reviewedBy->name ?? '—' }}</td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-3">
                            @if($batch->status === 'approved')
                                <a href="{{ route('payroll.export', $batch) }}" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f]">Download CSV</a>
                            @endif
                            <a href="{{ route('actions.show', $batch) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f]">{{ $isPending ? 'Review' : 'View' }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-[14px] text-[#6e6e64]">No payroll drafts yet. Choose a pay period above to make the first one.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{ $batches->links() }}
</div>
@endsection
