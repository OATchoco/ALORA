@if(!empty($latestUnreadNotification))
    <!-- Live Pop-Up Notification Alert Banner -->
    <div role="alert" class="mb-8 rounded-[24px] bg-[#14140f] text-[#f5f5eb] px-6 py-4 flex flex-wrap items-center justify-between gap-4 border border-[#beff50]">
        <div class="flex items-start gap-3.5 max-w-3xl">
            <span class="px-3 py-1 rounded-full bg-[#beff50] text-[#14140f] text-[10px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0 mt-0.5">
                New Alert{{ ($unreadNotificationsCount ?? 0) > 1 ? ' · '.$unreadNotificationsCount : '' }}
            </span>
            <div>
                <div class="text-[15px] font-medium text-[#ffffff]">{{ $latestUnreadNotification->title }}</div>
                <p class="text-[13px] text-[#d2d2c8] mt-0.5 leading-relaxed">{{ $latestUnreadNotification->message }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('notifications.open', $latestUnreadNotification) }}"
               class="px-5 py-2 rounded-full bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[13px] font-medium whitespace-nowrap transition-colors">
                Review Now &rarr;
            </a>
            <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                @csrf
                <button type="submit" class="text-[12px] text-[#b9b9b7] hover:text-[#ffffff] underline cursor-pointer">Dismiss</button>
            </form>
        </div>
    </div>
@endif
