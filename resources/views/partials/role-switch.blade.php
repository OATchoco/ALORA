@php $activeDemo = auth()->user()->email === 'admin2@alora.demo' ? 'hr_admin_peer' : auth()->user()->role; @endphp
<div class="flex flex-wrap items-center gap-2">
    <span class="text-[12px] text-[#6e6e64] whitespace-nowrap">View as</span>
    <div class="flex flex-wrap items-center bg-[#f5f5eb] p-1 rounded-[18px] border border-[#d2d2c8]" role="group" aria-label="Quick demo role switch">
        @foreach(['staff' => 'Staff', 'manager' => 'Manager', 'hr_admin' => 'HR Admin', 'hr_admin_peer' => 'HR Admin 2'] as $rKey => $rLabel)
            <form method="POST" action="{{ route('role.switch') }}">
                @csrf
                <input type="hidden" name="role" value="{{ $rKey }}">
                <button type="submit" @if($activeDemo === $rKey) aria-pressed="true" @endif
                        class="px-3 py-1 rounded-full text-[12px] font-medium whitespace-nowrap transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ $activeDemo === $rKey ? 'bg-[#beff50] text-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                    {{ $rLabel }}
                </button>
            </form>
        @endforeach
    </div>
</div>
