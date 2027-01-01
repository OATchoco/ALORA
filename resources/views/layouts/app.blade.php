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
                    screens: { nav: '1100px' },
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
@include('partials.sidebar')
@endauth

<div class="flex-1 flex flex-col min-w-0 {{ auth()->check() ? 'nav:pl-[256px]' : '' }}">
@auth
<!-- Top bar: where you are, role switch and alerts -->
<header class="sticky top-0 z-30 h-[64px] bg-[#ffffff] border-b border-[#d2d2c8]">
    <div class="h-full px-4 sm:px-8 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <button id="sidebar-open" type="button" aria-controls="sidebar" aria-expanded="false"
                    class="nav:hidden inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#f5f5eb] border border-[#d2d2c8] text-[13px] font-medium text-[#14140f] cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                Menu
            </button>
            @if($currentNav)
                @php $isSubPage = ! request()->routeIs($currentNav['route']); @endphp
                <nav aria-label="Breadcrumb" class="min-w-0">
                    <ol class="flex items-center gap-2 text-[13px] text-[#6e6e64] whitespace-nowrap">
                        <li class="hidden sm:block">{{ $currentNav['section'] }}</li>
                        <li class="hidden sm:block" aria-hidden="true">/</li>
                        <li class="{{ $isSubPage ? '' : 'font-medium text-[#14140f] truncate' }}">
                            @if($isSubPage)
                                <a href="{{ route($currentNav['route']) }}" class="hover:text-[#14140f] underline underline-offset-4">{{ $currentNav['label'] }}</a>
                            @else
                                <span aria-current="page">{{ $currentNav['label'] }}</span>
                            @endif
                        </li>
                        @if($isSubPage)
                            <li class="hidden sm:block" aria-hidden="true">/</li>
                            <li class="hidden sm:block max-w-[220px] truncate font-medium text-[#14140f]" aria-current="page">@yield('heading')</li>
                        @endif
                    </ol>
                </nav>
            @endif
        </div>

        <div class="flex items-center gap-4 shrink-0">
            <div class="hidden md:block">@include('partials.role-switch')</div>
            <div id="notification-bell">@include('partials.notification-bell')</div>
        </div>
    </div>
</header>
@endauth

<!-- Main Content Canvas -->
<main id="main-content" class="flex-1 w-full max-w-[1200px] mx-auto px-5 sm:px-8 py-8">
    @auth
        <div id="notification-banner">@include('partials.notification-banner')</div>

        <div class="mb-8 max-w-3xl space-y-1.5">
            <h1 class="text-[28px] sm:text-[32px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">@yield('heading')</h1>
            <p class="text-[15px] leading-[1.5] text-[#6e6e64]">@yield('subheading')</p>
        </div>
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

<footer class="mt-8 border-t border-[#d2d2c8]">
    <div class="max-w-[1200px] mx-auto px-5 sm:px-8 py-5 text-[12px] text-[#6e6e64]">
        ALORA is a prototype. All employees, salaries and records are simulated.
    </div>
</footer>
</div>

<script>
@auth
// Side bar on small screens
(() => {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openButton = document.getElementById('sidebar-open');
    const closeButton = document.getElementById('sidebar-close');

    const setOpen = (isOpen) => {
        sidebar.classList.toggle('hidden', !isOpen);
        sidebar.classList.toggle('flex', isOpen);
        backdrop.classList.toggle('hidden', !isOpen);
        openButton.setAttribute('aria-expanded', String(isOpen));
        (isOpen ? closeButton : openButton).focus();
    };

    openButton.addEventListener('click', () => setOpen(true));
    closeButton.addEventListener('click', () => setOpen(false));
    backdrop.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && openButton.getAttribute('aria-expanded') === 'true') setOpen(false);
    });

    sidebar.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
})();

// Check for new alerts every 15 seconds while this tab is visible
(() => {
    const bell = document.getElementById('notification-bell');
    const banner = document.getElementById('notification-banner');
    let version = @json($notificationVersion ?? '');

    const refresh = async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(@json(route('notifications.poll', [], false)), { headers: { Accept: 'application/json' } });
            if (response.status === 401) return clearInterval(timer);
            if (!response.ok) return;
            const data = await response.json();
            if (data.version === version) return;
            version = data.version;
            const wasOpen = bell.querySelector('details')?.open;
            bell.innerHTML = data.bell;
            bell.querySelector('details').open = wasOpen;
            banner.innerHTML = data.banner;
        } catch {
            // Offline or restarting: try again on the next round
        }
    };

    const timer = setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', refresh);
})();
@endauth
</script>
@stack('scripts')
</body>
</html>
