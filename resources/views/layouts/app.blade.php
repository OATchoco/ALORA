<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ALORA — AI-Powered HR Agent')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full text-slate-800 antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-72 bg-slate-900 text-slate-100 flex flex-col shrink-0">
        <div class="px-6 py-5 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-emerald-500 flex items-center justify-center font-bold text-white shadow">
                    A
                </div>
                <div>
                    <div class="font-bold text-lg tracking-tight leading-none">ALORA HR</div>
                    <div class="text-xs text-slate-400 mt-1">Fuzzy Autonomy &amp; RBAC-RAG</div>
                </div>
            </div>
        </div>

        <!-- Current User & Role Badge -->
        @auth
            @php
                $user = auth()->user();
                $roleColors = [
                    'hr_admin' => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                    'manager' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                    'staff' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                ];
                $badgeClass = $roleColors[$user->role] ?? 'bg-slate-700 text-slate-200 border-slate-600';
            @endphp
            <div class="px-5 py-4 border-b border-slate-800 bg-slate-900/60">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-sm font-semibold truncate">{{ $user->name }}</div>
                    <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full border {{ $badgeClass }}">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
                <div class="text-xs text-slate-400 mt-1 truncate">{{ $user->job_title ?? $user->email }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">
                    Scopes: <span class="text-slate-300 font-mono">{{ implode(', ', $user->allowedPolicyScopes()) }}</span>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-4 space-y-1">
                <a href="{{ route('chat.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('chat.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    <span>RBAC-RAG Agent Chat</span>
                </a>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span>HR Dashboard &amp; HITL</span>
                </a>

                <a href="{{ route('fuzzy.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('fuzzy.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    <span>Fuzzy Logic Simulator</span>
                </a>

                @if($user->isManager() || $user->isHrAdmin())
                    <a href="{{ route('audit.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('audit.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Audit Logs</span>
                    </a>
                @else
                    <div class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-sm text-slate-500 cursor-not-allowed" title="Restricted to Manager & HR Admin via RoleMiddleware">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>Audit Logs</span>
                        </span>
                        <span class="text-[10px] uppercase tracking-wider px-1.5 py-0.5 rounded bg-slate-800 text-slate-400">Locked</span>
                    </div>
                @endif
            </nav>

            <!-- Quick Role Switcher for Demo Testing -->
            <div class="px-4 py-4 border-t border-slate-800 space-y-3">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Quick Demo Role Switch</div>
                <div class="grid grid-cols-3 gap-1.5">
                    @foreach(['staff' => 'Staff', 'manager' => 'Manager', 'hr_admin' => 'HR Admin'] as $rKey => $rLabel)
                        <form method="POST" action="{{ route('role.switch') }}">
                            @csrf
                            <input type="hidden" name="role" value="{{ $rKey }}">
                            <button type="submit"
                                class="w-full py-1.5 px-1 rounded text-[11px] font-semibold transition {{ $user->role === $rKey ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                                {{ $rLabel }}
                            </button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-slate-800 hover:bg-rose-600/80 text-xs font-medium text-slate-300 hover:text-white transition flex items-center justify-center gap-2">
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        @endauth
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900">@yield('heading', 'ALORA Workspace')</h1>
                <p class="text-xs text-slate-500 mt-0.5">@yield('subheading', 'AI-Powered HR Agent System with Mamdani Fuzzy Logic Autonomy & Pre-Retrieval RBAC')</p>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    MySQL: alora_hr_mini
                </span>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-medium">
                    Simulated HR Data (RM)
                </span>
            </div>
        </header>

        <!-- Flash Messages -->
        <main class="flex-1 p-8 max-w-7xl w-full mx-auto">
            @if(session('status'))
                <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
