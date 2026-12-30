@php $needsAmount = $staffRequest->request_type === 'overtime_claim' && $staffRequest->day_type !== 'normal' && $staffRequest->status !== 'pending_manager'; @endphp
<form method="POST" action="{{ route('requests.approve', $staffRequest) }}" class="flex flex-wrap items-end gap-3">
    @csrf
    @if($needsAmount)
        <div>
            <label for="amount-{{ $staffRequest->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Overtime Amount (RM)</label>
            <input id="amount-{{ $staffRequest->id }}" type="number" name="manual_ot_amount" step="0.01" min="0.01" value="{{ old('manual_ot_amount') }}" class="w-40 rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
        </div>
    @endif
    <div class="flex-1 min-w-[200px]">
        <label for="notes-{{ $staffRequest->id }}" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Review Notes (Optional)</label>
        <input id="notes-{{ $staffRequest->id }}" type="text" name="review_notes" maxlength="500" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
    </div>
    <button type="submit" class="px-5 py-2.5 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium cursor-pointer">Approve</button>
    <button type="submit" formaction="{{ route('requests.reject', $staffRequest) }}" class="px-5 py-2.5 rounded-[28px] border border-[#14140f] text-[#14140f] hover:bg-[#14140f] hover:text-[#ffffff] text-[14px] font-medium transition-colors cursor-pointer">Reject</button>
</form>
