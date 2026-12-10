<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — ALORA HR Agent</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center p-6 bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-slate-100">
<div class="w-full max-w-5xl grid md:grid-cols-2 gap-8 items-center">
    <!-- Left Branding & FYP Summary -->
    <div class="space-y-6">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-xs font-semibold">
            Laravel Final Assessment Prototype
        </div>
        <h1 class="text-4xl font-extrabold tracking-tight text-white leading-tight">
            ALORA <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-emerald-400">HR Agent</span>
        </h1>
        <p class="text-slate-300 text-sm leading-relaxed">
            AI-Powered HR Agent System featuring <strong class="text-white">Mamdani Fuzzy Logic Autonomy Control</strong> and
            <strong class="text-white">Pre-Retrieval Role-Based Access Control (RBAC-RAG)</strong> backed by normalized MySQL tables.
        </p>

        <div class="grid grid-cols-3 gap-3 pt-2">
            <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30">
                <div class="text-xs font-bold text-emerald-400">Tier 1 (0–29)</div>
                <div class="text-[11px] text-slate-300 mt-1">Autonomous Execution (Shift Scheduling)</div>
            </div>
            <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30">
                <div class="text-xs font-bold text-amber-400">Tier 2 (30–59)</div>
                <div class="text-[11px] text-slate-300 mt-1">Draft for Approval (Attendance Anomalies)</div>
            </div>
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30">
                <div class="text-xs font-bold text-rose-400">Tier 3 (60–100)</div>
                <div class="text-[11px] text-slate-300 mt-1">Human-Only HITL (Payroll Drafting)</div>
            </div>
        </div>
    </div>

    <!-- Right Login Card -->
    <div class="bg-white text-slate-800 rounded-2xl shadow-2xl p-8 space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Sign in to ALORA</h2>
            <p class="text-xs text-slate-500 mt-1">Use the 1-click Demo Login buttons below or enter credentials manually.</p>
        </div>

        @if(session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- 1-Click Demo Login Buttons -->
        <div class="space-y-2.5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">1-Click Lecturer Demo Login</div>

            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <input type="hidden" name="role" value="staff">
                <button type="submit" class="w-full text-left p-3 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 transition flex items-center justify-between">
                    <div>
                        <div class="text-sm font-bold text-emerald-900">Staff — Operations Executive</div>
                        <div class="text-xs text-emerald-700 font-mono">staff@alora.demo / password</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Login &rarr;</span>
                </button>
            </form>

            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <input type="hidden" name="role" value="manager">
                <button type="submit" class="w-full text-left p-3 rounded-xl border border-amber-200 bg-amber-50/70 hover:bg-amber-100 transition flex items-center justify-between">
                    <div>
                        <div class="text-sm font-bold text-amber-900">Manager — Operations Manager</div>
                        <div class="text-xs text-amber-700 font-mono">manager@alora.demo / password</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-600 text-white text-xs font-semibold">Login &rarr;</span>
                </button>
            </form>

            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <input type="hidden" name="role" value="hr_admin">
                <button type="submit" class="w-full text-left p-3 rounded-xl border border-rose-200 bg-rose-50/70 hover:bg-rose-100 transition flex items-center justify-between">
                    <div>
                        <div class="text-sm font-bold text-rose-900">HR Admin — HR Administrator</div>
                        <div class="text-xs text-rose-700 font-mono">admin@alora.demo / password</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-xs font-semibold">Login &rarr;</span>
                </button>
            </form>
        </div>

        <div class="relative">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
            <div class="relative flex justify-center text-xs"><span class="px-2 bg-white text-slate-400">or sign in with email</span></div>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1" for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       placeholder="admin@alora.demo"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1" for="password">Password</label>
                <input id="password" name="password" type="password" required
                       placeholder="password"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition">
                Sign In
            </button>
        </form>
    </div>
</div>
</body>
</html>
