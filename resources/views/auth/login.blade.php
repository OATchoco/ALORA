<!DOCTYPE html>
<html lang="en" class="h-full bg-[#ffffff]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — ALORA HR Agent</title>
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
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'OTSono', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
            color: #14140f;
            background: #ffffff;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#ffffff] text-[#14140f] font-normal antialiased selection:bg-[#beff50] selection:text-[#14140f]">

<!-- Minimal Top Wordmark Header -->
<header class="border-b border-[#d2d2c8] bg-[#ffffff]">
    <div class="max-w-[1200px] mx-auto px-5 sm:px-8 py-5 flex items-center justify-between gap-4">
        <a href="{{ route('login') }}" aria-label="ALORA" class="inline-flex items-center">
            <x-alora-logo variant="dark" size="lg" />
        </a>
        <div class="flex items-center gap-3">
            <span class="px-3.5 py-1 rounded-full bg-[#f5f5eb] text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f] whitespace-nowrap">
                Laravel Assessment
            </span>
            <span class="hidden sm:inline-block px-3.5 py-1 rounded-full bg-[#beff50] text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f] whitespace-nowrap">
                MySQL · alora_hr_mini
            </span>
        </div>
    </div>
</header>

<main class="flex-1 w-full max-w-[1200px] mx-auto px-5 sm:px-8 py-12 sm:py-16 space-y-12">
    <!-- Hero Split: Electric Lime Display Panel + Warm Parchment Login Card -->
    <div class="grid lg:grid-cols-12 gap-6 items-stretch">
        <!-- Left Electric Lime Accent Surface -->
        <section class="lg:col-span-6 rounded-[28px] bg-[#beff50] p-8 sm:p-12 flex flex-col justify-between gap-10">
            <div class="space-y-6">
                <div class="inline-block px-3.5 py-1 rounded-full bg-[#14140f] text-[#f5f5eb] text-[11px] font-medium uppercase tracking-[0.1em]">
                    HR Autonomy &amp; RBAC-RAG
                </div>

                <h1 class="text-[44px] sm:text-[60px] font-medium tracking-[-0.03em] leading-[0.96] text-[#14140f]">
                    Controlled AI for HR operations.
                </h1>

                <p class="text-[16px] font-normal leading-[1.5] text-[#14140f] max-w-md">
                    Deterministic Mamdani Fuzzy Logic scores every request from 0 to 100 while Pre-Retrieval RBAC blocks unauthorized salary queries before MySQL executes.
                </p>
            </div>

            <!-- 3 Autonomy Tiers Editorial Strip -->
            <div class="space-y-3 pt-6 border-t border-[#14140f]/20">
                <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#14140f]">Autonomy Control Matrix</div>

                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="rounded-[18px] bg-[#ffffff] p-4 space-y-1">
                        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Tier 1 · 0–30</div>
                        <div class="text-[15px] font-medium text-[#14140f]">Autonomous</div>
                        <div class="text-[12px] text-[#6e6e64] leading-[1.35]">Shift scheduling auto-commits.</div>
                    </div>
                    <div class="rounded-[18px] bg-[#f5f5eb] p-4 space-y-1">
                        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Tier 2 · >30–60</div>
                        <div class="text-[15px] font-medium text-[#14140f]">Draft Queue</div>
                        <div class="text-[12px] text-[#6e6e64] leading-[1.35]">Attendance and payroll drafts await HR Admin.</div>
                    </div>
                    <div class="rounded-[18px] bg-[#30302a] p-4 space-y-1 text-[#f5f5eb]">
                        <div class="text-[10px] font-medium uppercase tracking-[0.1em] text-[#beff50]">Tier 3 · >60</div>
                        <div class="text-[15px] font-medium text-[#ffffff]">HITL Only</div>
                        <div class="text-[12px] text-[#d2d2c8] leading-[1.35]">High risk or unclear requests.</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Right Warm Parchment Sign-In Container -->
        <section class="lg:col-span-6 rounded-[28px] bg-[#f5f5eb] p-8 sm:p-12 flex flex-col justify-between gap-8">
            <div class="space-y-6">
                <div class="space-y-2">
                    <div class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">Lecturer Quick Access</div>
                    <h2 class="text-[28px] font-medium tracking-[-0.03em] leading-[1.14] text-[#14140f]">
                        Sign in to ALORA
                    </h2>
                    <p class="text-[14px] text-[#6e6e64] leading-[1.45]">
                        Select any 1-click demo profile below to test Pre-Retrieval RBAC across all three roles.
                    </p>
                </div>

                @if(session('status'))
                    <div role="status" class="rounded-[18px] bg-[#beff50] px-4 py-3 text-[13px] font-medium text-[#14140f]">
                        {{ session('status') }}
                    </div>
                @endif

                <!-- 1-Click Demo Role Cards -->
                <div class="space-y-3">
                    <form method="POST" action="{{ route('demo.login') }}">
                        @csrf
                        <input type="hidden" name="role" value="staff">
                        <button type="submit"
                                class="w-full text-left rounded-[18px] bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] px-5 py-4 flex items-center justify-between gap-4 transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[15px] font-medium text-[#14140f] whitespace-nowrap">Staff</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">public</span>
                                </div>
                                <div class="text-[13px] text-[#6e6e64] mt-0.5 truncate">Operations Executive · staff@alora.demo</div>
                            </div>
                            <span class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] whitespace-nowrap shrink-0">Enter &rarr;</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo.login') }}">
                        @csrf
                        <input type="hidden" name="role" value="manager">
                        <button type="submit"
                                class="w-full text-left rounded-[18px] bg-[#ffffff] hover:bg-[#beff50] border border-[#d2d2c8] hover:border-[#14140f] px-5 py-4 flex items-center justify-between gap-4 transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[15px] font-medium text-[#14140f] whitespace-nowrap">Manager</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap">public · manager</span>
                                </div>
                                <div class="text-[13px] text-[#6e6e64] mt-0.5 truncate">Operations Manager · manager@alora.demo</div>
                            </div>
                            <span class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] whitespace-nowrap shrink-0">Enter &rarr;</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo.login') }}">
                        @csrf
                        <input type="hidden" name="role" value="hr_admin">
                        <button type="submit"
                                class="w-full text-left rounded-[18px] bg-[#30302a] hover:bg-[#14140f] px-5 py-4 flex items-center justify-between gap-4 transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[15px] font-medium text-[#ffffff] whitespace-nowrap">HR Admin</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#beff50] text-[10px] font-medium uppercase tracking-[0.1em] text-[#14140f] whitespace-nowrap">full clearance</span>
                                </div>
                                <div class="text-[13px] text-[#d2d2c8] mt-0.5 truncate">HR Administrator · admin@alora.demo</div>
                            </div>
                            <span class="text-[14px] font-medium text-[#beff50] border-b border-[#beff50] whitespace-nowrap shrink-0">Enter &rarr;</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo.login') }}">
                        @csrf
                        <input type="hidden" name="role" value="hr_admin_peer">
                        <button type="submit" class="text-[13px] text-[#6e6e64] hover:text-[#14140f] border-b border-[#d2d2c8] cursor-pointer">Enter as the second HR Admin (approves the first HR Admin's requests)</button>
                    </form>
                </div>
            </div>

            <!-- Manual Credentials Form -->
            <div class="pt-6 border-t border-[#d2d2c8]">
                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="email" class="block text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                                   placeholder="admin@alora.demo"
                                   class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                            @error('email')
                                <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password" class="block text-[11px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Password</label>
                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                   placeholder="password"
                                   class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] placeholder:text-[#919183] focus:border-[#14140f] focus:outline-none">
                            @error('password')
                                <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <button type="submit"
                            class="w-full rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium py-3.5 px-6 transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f]">
                        Sign in with email &rarr;
                    </button>
                </form>
            </div>
        </section>
    </div>
</main>

<!-- Dark Footer -->
<footer class="bg-[#14140f] text-[#f5f5eb]">
    <div class="max-w-[1200px] mx-auto px-5 sm:px-8 py-8 flex flex-wrap items-center justify-between gap-4 text-[13px] text-[#b9b9b7]">
        <x-alora-logo variant="light" size="sm" />
        <span>100% Simulated Malaysian HR Dataset (RM) · Zero Live Disbursement</span>
    </div>
</footer>
</body>
</html>
