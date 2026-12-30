<!DOCTYPE html>
<html lang="en" class="h-full bg-[#ffffff]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ALORA — AI-Powered HR Agent')</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"OTSono"', '"Inter"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        lime: {
                            electric: '#beff50',
                        },
                        ink: '#14140f',
                        parchment: '#f5f5eb',
                        ash: '#d2d2c8',
                        graphite: '#6e6e64',
                        charcoal: '#30302a',
                        stone: '#919183',
                        smoke: '#b9b9b7',
                    },
                }
            }
        }
    </script>
    <style>
        :root {
            --color-electric-lime: #beff50;
            --color-off-black-ink: #14140f;
            --color-off-white-canvas: #f5f5eb;
            --color-pure-white: #ffffff;
            --color-ash: #d2d2c8;
            --color-graphite: #6e6e64;
            --color-deep-charcoal: #30302a;
            --color-stone: #919183;
            --color-smoke: #b9b9b7;
            --font-otsono: 'OTSono', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
            --radius-tags: 9999px;
            --radius-cards: 28px;
            --radius-inner: 18px;
            --radius-pills: 9999px;
            --radius-inputs: 8px;
            --radius-buttons: 28px;
        }
        body {
            font-family: var(--font-otsono);
            font-weight: 400;
            color: var(--color-off-black-ink);
            background-color: var(--color-pure-white);
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
        /* Flat tactile range slider matching DESIGN.md */
        input[type="range"].alora-slider {
            -webkit-appearance: none;
            appearance: none;
            height: 6px;
            border-radius: 9999px;
            background: #d2d2c8;
        }
        input[type="range"].alora-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 22px;
            height: 22px;
            border-radius: 9999px;
            background: #beff50;
            border: 2px solid #14140f;
            cursor: pointer;
            transition: transform 150ms ease;
        }
        input[type="range"].alora-slider::-webkit-slider-thumb:hover {
            transform: scale(1.08);
        }
        input[type="range"].alora-slider:focus-visible {
            outline: 2px solid #14140f;
            outline-offset: 4px;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#ffffff] text-[#14140f] font-normal antialiased selection:bg-[#beff50] selection:text-[#14140f]">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:px-5 focus:py-2.5 focus:rounded-full focus:bg-[#beff50] focus:text-[#14140f] focus:text-[14px] focus:font-medium">
    Skip to main content
</a>

@auth
@php
    $user = auth()->user();
    $roleTagClass = match($user->role) {
        'hr_admin' => 'bg-[#14140f] text-[#beff50]',
        'manager'  => 'bg-[#f5f5eb] text-[#14140f] border border-[#14140f]',
        default    => 'bg-[#beff50] text-[#14140f]',
    };
@endphp

<!-- Editorial Single Top Bar -->
<header class="sticky top-0 z-30 bg-[#ffffff] border-b border-[#d2d2c8]">
    <div class="max-w-[1200px] mx-auto px-5 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
        <!-- Typographic Wordmark -->
        <div class="flex items-center gap-6">
            <a href="{{ route('chat.index') }}"
               aria-label="ALORA Home"
               class="inline-flex items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] rounded-[8px]">
                <x-alora-logo variant="dark" size="md" />
            </a>

            <!-- Primary Ghost Text Nav Links -->
            @php
                $activeDemo = $user->email === 'admin2@alora.demo' ? 'hr_admin_peer' : $user->role;
                $isCrudRoute = request()->routeIs('employees.*', 'policies.*', 'shifts.*', 'attendance.*', 'departments.*', 'requests.*', 'emails.*');
                $hrRecordsHome = ($user->isManager() || $user->isHrAdmin()) ? route('employees.index') : route('shifts.index');
            @endphp
            <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-6">
                <a href="{{ route('chat.index') }}"
                   aria-current="{{ request()->routeIs('chat.*') ? 'page' : 'false' }}"
                   class="py-1 text-[14px] font-medium whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ request()->routeIs('chat.*') ? 'text-[#14140f] border-b border-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                    Agent Chat
                </a>
                <a href="{{ route('dashboard') }}"
                   aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}"
                   class="py-1 text-[14px] font-medium whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ request()->routeIs('dashboard') ? 'text-[#14140f] border-b border-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                    {{ $user->isStaff() ? 'My Dashboard' : 'HR Dashboard' }}
                </a>
                <a href="{{ $hrRecordsHome }}"
                   aria-current="{{ $isCrudRoute ? 'page' : 'false' }}"
                   class="py-1 text-[14px] font-medium whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ $isCrudRoute ? 'text-[#14140f] border-b border-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                    {{ $user->isStaff() ? 'My Records' : 'HR Records' }}
                </a>
                @if($user->isHrAdmin())
                    <a href="{{ route('fuzzy.index') }}"
                       aria-current="{{ request()->routeIs('fuzzy.*') ? 'page' : 'false' }}"
                       class="py-1 text-[14px] font-medium whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ request()->routeIs('fuzzy.*') ? 'text-[#14140f] border-b border-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                        Fuzzy Simulator
                    </a>
                @endif
                @if($user->isManager() || $user->isHrAdmin())
                    <a href="{{ route('audit.index') }}"
                       aria-current="{{ request()->routeIs('audit.*') ? 'page' : 'false' }}"
                       class="py-1 text-[14px] font-medium whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ request()->routeIs('audit.*') ? 'text-[#14140f] border-b border-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                        Audit Logs
                    </a>
                @endif
            </nav>
        </div>

        <!-- Right Notification Bell + Role Switcher + Sign Out -->
        <div class="flex flex-wrap items-center gap-3">
            <!-- Live In-App Notification Bell Dropdown -->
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
                        @if($user->isManager() || $user->isHrAdmin())
                            <a href="{{ route('emails.index') }}" class="font-medium text-[#14140f] border-b border-[#14140f]">Email Outbox</a>
                        @endif
                    </div>
                </div>
            </details>

            <!-- Quick Demo Role Switcher Pills -->
            <div class="hidden sm:flex items-center bg-[#f5f5eb] p-1 rounded-full border border-[#d2d2c8]" role="group" aria-label="Quick demo role switch">
                @foreach(['staff' => 'Staff', 'manager' => 'Manager', 'hr_admin' => 'HR Admin', 'hr_admin_peer' => 'HR Admin 2'] as $rKey => $rLabel)
                    <form method="POST" action="{{ route('role.switch') }}">
                        @csrf
                        <input type="hidden" name="role" value="{{ $rKey }}">
                        <button type="submit"
                                class="px-3 py-1 rounded-full text-[12px] font-medium whitespace-nowrap transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ $activeDemo === $rKey ? 'bg-[#beff50] text-[#14140f]' : 'text-[#6e6e64] hover:text-[#14140f]' }}">
                            {{ $rLabel }}
                        </button>
                    </form>
                @endforeach
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5 hover:opacity-70 transition-opacity whitespace-nowrap cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                    Sign out
                </button>
            </form>

            <!-- Mobile Nav Toggle -->
            <button id="mobile-nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false"
                    class="md:hidden px-3.5 py-1.5 rounded-full bg-[#f5f5eb] border border-[#d2d2c8] text-[12px] font-medium uppercase tracking-[0.1em] text-[#14140f] cursor-pointer">
                Menu
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Panel -->
    <div id="mobile-nav-panel" class="hidden md:hidden border-t border-[#d2d2c8] bg-[#f5f5eb] px-5 py-4 space-y-3">
        <nav class="flex flex-col gap-2">
            <a href="{{ route('chat.index') }}" class="text-[15px] font-medium {{ request()->routeIs('chat.*') ? 'text-[#14140f]' : 'text-[#6e6e64]' }}">Agent Chat</a>
            <a href="{{ route('dashboard') }}" class="text-[15px] font-medium {{ request()->routeIs('dashboard') ? 'text-[#14140f]' : 'text-[#6e6e64]' }}">{{ $user->isStaff() ? 'My Dashboard' : 'HR Dashboard' }}</a>
            <a href="{{ $hrRecordsHome }}" class="text-[15px] font-medium {{ $isCrudRoute ? 'text-[#14140f]' : 'text-[#6e6e64]' }}">{{ $user->isStaff() ? 'My Records' : 'HR Records (CRUD)' }}</a>
            @if($user->isHrAdmin())
                <a href="{{ route('fuzzy.index') }}" class="text-[15px] font-medium {{ request()->routeIs('fuzzy.*') ? 'text-[#14140f]' : 'text-[#6e6e64]' }}">Fuzzy Simulator</a>
            @endif
            @if($user->isManager() || $user->isHrAdmin())
                <a href="{{ route('audit.index') }}" class="text-[15px] font-medium {{ request()->routeIs('audit.*') ? 'text-[#14140f]' : 'text-[#6e6e64]' }}">Audit Logs</a>
            @endif
        </nav>
        <div class="pt-3 border-t border-[#d2d2c8] flex flex-wrap gap-2">
            @foreach(['staff' => 'Staff', 'manager' => 'Manager', 'hr_admin' => 'HR Admin', 'hr_admin_peer' => 'HR Admin 2'] as $rKey => $rLabel)
                <form method="POST" action="{{ route('role.switch') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ $rKey }}">
                    <button type="submit" class="px-3.5 py-1.5 rounded-full text-[12px] font-medium {{ $activeDemo === $rKey ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#ffffff] text-[#6e6e64] border border-[#d2d2c8]' }}">
                        {{ $rLabel }}
                    </button>
                </form>
            @endforeach
        </div>
    </div>
</header>

<!-- Editorial Page Header Band -->
<section class="border-b border-[#d2d2c8] bg-[#ffffff]">
    <div class="max-w-[1200px] mx-auto px-5 sm:px-8 py-8 sm:py-10 flex flex-wrap items-end justify-between gap-6">
        <div class="space-y-2.5 max-w-2xl">
            <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">
                @yield('eyebrow', 'ALORA HR GOVERNANCE SYSTEM')
            </div>
            <h1 class="text-[32px] sm:text-[40px] font-medium tracking-[-0.03em] leading-[1.06] text-[#14140f]">
                @yield('heading', 'ALORA Workspace')
            </h1>
            <p class="text-[15px] sm:text-[16px] font-normal leading-[1.5] text-[#6e6e64]">
                @yield('subheading', 'Mamdani Fuzzy Logic Autonomy Control & Pre-Retrieval RBAC-RAG.')
            </p>
        </div>

        <!-- Active Identity & Scope Strip -->
        <div class="bg-[#f5f5eb] rounded-[18px] px-5 py-3.5 flex flex-wrap items-center gap-3">
            <div>
                <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Active Operator</div>
                <div class="text-[14px] font-medium text-[#14140f] mt-0.5">{{ $user->name }}</div>
                <div class="text-[12px] font-normal text-[#6e6e64]">Scopes: {{ implode(' · ', $user->allowedPolicyScopes()) }}</div>
            </div>
            <span class="px-3 py-1 rounded-full text-[11px] font-medium uppercase tracking-[0.1em] whitespace-nowrap shrink-0 {{ $roleTagClass }}">
                {{ $user->roleLabel() }}
            </span>
        </div>
    </div>
</section>
@endauth

<!-- Main Content Canvas -->
<main id="main-content" class="flex-1 w-full max-w-[1200px] mx-auto px-5 sm:px-8 py-10 sm:py-12">
    @auth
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
    @endauth

    @if(session('status'))
        <div role="status" class="mb-8 rounded-[18px] bg-[#beff50] px-6 py-4 text-[14px] font-medium text-[#14140f] flex items-center justify-between gap-3">
            <span>{{ session('status') }}</span>
            <span class="text-[10px] uppercase tracking-[0.1em] whitespace-nowrap shrink-0">Confirmed</span>
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="mb-8 rounded-[18px] bg-[#14140f] px-6 py-4 text-[14px] font-medium text-[#f5f5eb] flex items-center justify-between gap-3">
            <span>{{ session('error') }}</span>
            <span class="px-2.5 py-0.5 rounded-full bg-[#beff50] text-[#14140f] text-[10px] uppercase tracking-[0.1em] whitespace-nowrap shrink-0">Restricted</span>
        </div>
    @endif
    @if($errors->any())
        <div role="alert" class="mb-8 rounded-[18px] bg-[#14140f] px-6 py-4 text-[14px] font-normal text-[#f5f5eb]">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<!-- Dark Inverted Editorial Footer (#14140f) -->
<footer class="bg-[#14140f] text-[#f5f5eb] mt-16">
    <div class="max-w-[1200px] mx-auto px-5 sm:px-8 py-14 grid sm:grid-cols-3 gap-10">
        <div class="space-y-3">
            <div><x-alora-logo variant="light" size="md" /></div>
            <p class="text-[14px] font-normal text-[#b9b9b7] leading-[1.5]">
                AI-Powered HR Agent prototype combining deterministic Mamdani Fuzzy Logic Autonomy with Pre-Retrieval RBAC-RAG.
            </p>
        </div>
        <div class="space-y-2.5">
            <div class="text-[12px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">Autonomy Tiers</div>
            <ul class="space-y-1.5 text-[14px] text-[#f5f5eb]">
                <li>Tier 1 (0–29) · Autonomous Execution</li>
                <li>Tier 2 (30–59) · Draft for Approval</li>
                <li>Tier 3 (60–100) · Human-Only HITL</li>
            </ul>
        </div>
        <div class="space-y-2.5">
            <div class="text-[12px] font-medium uppercase tracking-[0.1em] text-[#d2d2c8]">Database &amp; Safety</div>
            <ul class="space-y-1.5 text-[14px] text-[#f5f5eb]">
                <li>MySQL · alora_hr_mini (InnoDB)</li>
                <li>100% Simulated MY HR Dataset (RM)</li>
                <li>Unsafe-Action Target · 0.0%</li>
            </ul>
        </div>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('mobile-nav-toggle');
    const panel = document.getElementById('mobile-nav-panel');
    if (toggle && panel) {
        toggle.addEventListener('click', () => {
            const isHidden = panel.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', String(!isHidden));
        });
    }
});
</script>
@stack('scripts')
</body>
</html>
