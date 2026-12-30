@php
    $statusClass = match($staffRequest->status) {
        'approved' => 'bg-[#beff50] text-[#14140f]',
        'rejected' => 'bg-[#14140f] text-[#f5f5eb]',
        'cancelled' => 'bg-[#f5f5eb] text-[#6e6e64]',
        default => 'bg-[#ffffff] text-[#14140f] border border-[#14140f]',
    };
@endphp
<span class="inline-block px-3 py-1 rounded-full text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap {{ $statusClass }}">{{ $staffRequest->statusLabel() }}</span>
