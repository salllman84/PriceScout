<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Partner Portal') — {{ $partnerStore->name }} | PriceScout</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 font-sans antialiased">
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
        $activeRole = $currentUser->roleProfile();
        $isPreviewing = $currentUser->isImpersonatingRole();
        $navItems = $activeRole->navigation();
        $badgeCounts = [
            'open_partner_reports' => (int) ($openPartnerReportsCount ?? 0),
        ];
    @endphp

    <div class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col">
        @if ($isPreviewing)
            <div class="shrink-0 bg-amber-400 text-slate-950 px-5 sm:px-8 py-2.5 flex flex-wrap items-center justify-between gap-3 border-b border-amber-500">
                <div class="text-xs sm:text-sm font-semibold">
                    Super Admin Merchant Preview — Viewing scoped portal for {{ $partnerStore->name }} only.
                </div>
                <form method="POST" action="{{ route('admin.impersonate.stop') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                        Exit Preview
                    </button>
                </form>
            </div>
        @endif

        <div class="flex-1 min-h-0 flex flex-col lg:flex-row lg:overflow-hidden">
            {{-- Merchant Partner Sidebar driven purely by MerchantRole::navigation() --}}
            <aside class="w-full lg:w-64 shrink-0 bg-slate-900 text-slate-100 flex flex-col lg:h-full lg:overflow-hidden">
                <div class="px-5 h-16 shrink-0 flex items-center justify-between border-b border-slate-800">
                    <a href="{{ route('partner.overview') }}" class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-teal-500 text-slate-950 font-bold text-sm shrink-0">
                            PS
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold tracking-tight text-white truncate">{{ $partnerStore->name }}</div>
                            <div class="text-[11px] text-teal-300">Merchant Portal</div>
                        </div>
                    </a>

                    <button
                        type="button"
                        data-mobile-menu-toggle
                        aria-expanded="false"
                        aria-label="Toggle partner menu"
                        class="lg:hidden px-2.5 py-1.5 rounded-lg border border-slate-700 text-xs font-semibold text-slate-200 hover:bg-slate-800"
                    >
                        Menu
                    </button>
                </div>

                <div class="lg:flex-1 lg:min-h-0 lg:overflow-y-auto overscroll-contain sidebar-scroll flex flex-col justify-between">
                    <nav data-mobile-menu-panel class="hidden lg:block px-3 py-4 space-y-1" aria-label="Partner portal sections">
                        @foreach ($navItems as $item)
                            @php
                                $isActive = request()->routeIs(...$item['active_patterns']);
                                $badgeKey = $item['badge_key'] ?? null;
                                $badgeCount = $badgeKey ? ($badgeCounts[$badgeKey] ?? 0) : 0;
                            @endphp
                            <a
                                href="{{ route($item['route']) }}"
                                class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $isActive ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($badgeCount > 0)
                                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold bg-rose-500 text-white tabular-nums">
                                        {{ $badgeCount }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </nav>

                    <div class="hidden lg:block p-4 border-t border-slate-800 space-y-3">
                        <div class="rounded-xl bg-slate-800/70 p-3">
                            <div class="text-xs font-semibold text-white truncate">{{ $currentUser->name }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $currentUser->email }}</div>
                            <span class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide {{ $activeRole->badgeClasses() }}">
                                {{ $activeRole->label() }}
                            </span>
                        </div>

                        <div class="flex flex-col gap-1.5 text-xs">
                            <a href="{{ route('search', ['store' => $partnerStore->slug]) }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                View Store Listings ↗
                            </a>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-3 py-1.5 rounded-lg text-rose-300 hover:bg-rose-500/10 hover:text-rose-200 transition cursor-pointer">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Independently Scrollable Right Content Pane --}}
            <div class="flex-1 min-w-0 lg:h-full lg:overflow-y-auto overscroll-contain flex flex-col">
                <header class="shrink-0 lg:sticky lg:top-0 lg:z-10 bg-white/95 backdrop-blur-xs border-b border-slate-200 px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 truncate">
                            @yield('heading', 'Partner Dashboard')
                        </h1>
                        @if ($partnerStore->is_verified_partner)
                            <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800 border border-sky-200">
                                Verified Partner
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 text-xs">
                        <span class="lg:hidden font-semibold text-slate-700">{{ $currentUser->name }}</span>
                        <form method="POST" action="{{ route('admin.logout') }}" class="lg:hidden">
                            @csrf
                            <button type="submit" class="font-semibold text-rose-600">Sign Out</button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 p-5 sm:p-8 max-w-7xl w-full mx-auto space-y-6">
                    @if (session('partner_status') || session('admin_status'))
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            {{ session('partner_status') ?? session('admin_status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>
</body>
</html>
