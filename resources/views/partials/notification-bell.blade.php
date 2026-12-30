<details class="relative">
    <summary class="list-none cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border transition-colors {{ ($unreadNotificationsCount ?? 0) > 0 ? 'bg-[#14140f] text-[#beff50] border-[#14140f]' : 'bg-[#f5f5eb] text-[#14140f] border-[#d2d2c8] hover:border-[#14140f]' }}"
             aria-label="Notifications ({{ $unreadNotificationsCount ?? 0 }} unread)">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <span class="text-[11px] font-medium tabular-nums">{{ $unreadNotificationsCount ?? 0 }}</span>
    </summary>

    <div class="absolute right-0 mt-2 w-[340px] max-w-[90vw] rounded-[20px] bg-[#ffffff] border border-[#14140f] overflow-hidden z-50">
        <div class="px-4 py-3 bg-[#14140f] text-[#f5f5eb] flex items-center justify-between gap-2">
            <span class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#beff50]">Notifications ({{ $unreadNotificationsCount ?? 0 }} unread)</span>
            @if(($unreadNotificationsCount ?? 0) > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="text-[11px] text-[#f5f5eb] underline hover:text-[#beff50] cursor-pointer">Mark all read</button>
                </form>
            @endif
        </div>
        <div class="divide-y divide-[#d2d2c8] max-h-[340px] overflow-y-auto">
            @forelse($navNotifications ?? collect() as $notif)
                <a href="{{ route('notifications.open', $notif) }}"
                   class="block px-4 py-3 hover:bg-[#f5f5eb] transition-colors {{ $notif->is_read ? 'bg-[#ffffff]' : 'bg-[#beff50]/20' }}">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[13px] font-medium text-[#14140f] leading-snug">{{ $notif->title }}</span>
                        @if(! $notif->is_read)
                            <span class="w-2 h-2 rounded-full bg-[#14140f] mt-1.5 shrink-0"></span>
                        @endif
                    </div>
                    <p class="text-[12px] text-[#6e6e64] mt-1 line-clamp-2 leading-relaxed">{{ $notif->message }}</p>
                    <div class="text-[10px] uppercase tracking-[0.08em] text-[#919183] mt-1.5">{{ $notif->created_at->diffForHumans() }}</div>
                </a>
            @empty
                <div class="px-4 py-8 text-center text-[13px] text-[#6e6e64]">No notifications yet.</div>
            @endforelse
        </div>
        <div class="px-4 py-2.5 bg-[#f5f5eb] border-t border-[#d2d2c8] flex items-center justify-between text-[12px]">
            <a href="{{ route('requests.index') }}" class="font-medium text-[#14140f] border-b border-[#14140f]">Requests</a>
            <a href="{{ route('telegram.index') }}" class="font-medium text-[#14140f] border-b border-[#14140f]">Telegram Alerts</a>
            @if(! auth()->user()->isStaff())
                <a href="{{ route('emails.index') }}" class="font-medium text-[#14140f] border-b border-[#14140f]">Email Outbox</a>
            @endif
        </div>
    </div>
</details>
