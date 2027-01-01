@php
    $icons = [
        'home' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/><path d="M9 11h7M9 14h4"/>',
        'inbox' => '<path d="M4 4h16v16H4z"/><path d="M4 14h5l1 2h4l1-2h5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'book' => '<path d="M5 4h13a1 1 0 0 1 1 1v15H6a2 2 0 0 1-2-2V5a1 1 0 0 1 1-1z"/><path d="M4 18a2 2 0 0 1 2-2h13M8 8h7"/>',
        'send' => '<path d="M21 3L3 10l7 3 3 7z"/><path d="M21 3L10 13"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 8M19 15c2 1 3 3 3 6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'building' => '<path d="M5 21V4h10v17M15 9h5v12M3 21h19M8 8h4M8 12h4M8 16h4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M16 15h2"/>',
        'percent' => '<path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="14" cy="18" r="2"/>',
    ];
@endphp
<div id="sidebar-backdrop" class="hidden fixed inset-0 z-40 bg-[#14140f]/50 nav:hidden"></div>

<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-[256px] max-w-[85vw] hidden nav:flex flex-col bg-[#f5f5eb] border-r border-[#d2d2c8]">
    <div class="h-[64px] shrink-0 px-5 flex items-center justify-between border-b border-[#d2d2c8]">
        <a href="{{ route('dashboard') }}" aria-label="ALORA Home" class="inline-flex items-center rounded-[8px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
            <x-alora-logo variant="dark" size="md" />
        </a>
        <button id="sidebar-close" type="button" aria-label="Close menu" class="nav:hidden w-9 h-9 rounded-full text-[22px] leading-none cursor-pointer hover:bg-[#ffffff]">&times;</button>
    </div>

    <nav aria-label="Primary navigation" class="flex-1 overflow-y-auto [scrollbar-width:thin] px-3 py-3 space-y-3.5">
        @foreach($navigation as $section => $items)
            <div>
                <div class="px-3 mb-1 text-[11px] font-medium text-[#6e6e64]">{{ $section }}</div>
                <ul class="space-y-0.5">
                    @foreach($items as $item)
                        <li>
                            <a href="{{ route($item['route']) }}"
                               @if($item['active']) aria-current="page" @endif
                               class="flex items-center gap-3 px-3 py-[7px] rounded-[12px] text-[14px] font-medium text-[#14140f] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ $item['active'] ? 'bg-[#beff50]' : 'hover:bg-[#ffffff]' }}">
                                <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$item['icon']] !!}</svg>
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if($item['badge'] > 0)
                                    <span class="min-w-[22px] px-1.5 py-0.5 rounded-full bg-[#14140f] text-[#beff50] text-[11px] text-center tabular-nums">{{ $item['badge'] }}<span class="sr-only"> waiting for you</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-[#d2d2c8] px-5 py-4 space-y-3">
        <div class="md:hidden">@include('partials.role-switch')</div>
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[13px] font-medium text-[#14140f] truncate">{{ auth()->user()->name }}</div>
                <div class="text-[12px] text-[#6e6e64]">{{ auth()->user()->roleLabel() }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70 cursor-pointer whitespace-nowrap">Sign out</button>
            </form>
        </div>
    </div>
</aside>
