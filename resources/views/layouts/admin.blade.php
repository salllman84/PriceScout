<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — PriceScout Operations</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 font-sans antialiased">
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
        $isSuperAdmin = $currentUser->hasRole('super_admin');
        $canMarketing = $currentUser->hasRole('super_admin', 'marketer');
        $navItems = [
            [
                'label' => 'Overview',
                'route' => 'admin.dashboard',
                'active' => request()->routeIs('admin.dashboard'),
                'visible' => true,
            ],
            [
                'label' => 'Click Analytics',
                'route' => 'admin.analytics.index',
                'active' => request()->routeIs('admin.analytics.*'),
                'visible' => $canMarketing,
            ],
            [
                'label' => 'Stores & Scrapers',
                'route' => 'admin.stores.index',
                'active' => request()->routeIs('admin.stores.*'),
                'visible' => $canMarketing,
            ],
            [
                'label' => 'Products & Affiliates',
                'route' => 'admin.products.index',
                'active' => request()->routeIs('admin.products.*', 'admin.listings.*'),
                'visible' => true,
            ],
            [
                'label' => 'Marketing & Settings',
                'route' => 'admin.settings.index',
                'active' => request()->routeIs('admin.settings.*'),
                'visible' => $canMarketing,
            ],
            [
                'label' => 'Price Reports',
                'route' => 'admin.reports.index',
                'active' => request()->routeIs('admin.reports.*'),
                'visible' => true,
                'badge' => ($openReportsCount ?? 0) > 0 ? (int) $openReportsCount : null,
            ],
            [
                'label' => 'Team Management',
                'route' => 'admin.users.index',
                'active' => request()->routeIs('admin.users.*'),
                'visible' => $isSuperAdmin,
            ],
        ];
    @endphp

    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Dark Operations Sidebar --}}
        <aside class="w-full lg:w-64 shrink-0 bg-slate-900 text-slate-100 flex flex-col justify-between">
            <div>
                <div class="px-5 h-16 flex items-center justify-between border-b border-slate-800">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-500 text-white font-bold text-sm">
                            PS
                        </span>
                        <div>
                            <div class="text-sm font-bold tracking-tight text-white">PriceScout Admin</div>
                            <div class="text-[11px] text-slate-400">Internal Platform</div>
                        </div>
                    </a>

                    <button
                        type="button"
                        data-mobile-menu-toggle
                        aria-expanded="false"
                        aria-label="Toggle admin menu"
                        class="lg:hidden px-2.5 py-1.5 rounded-lg border border-slate-700 text-xs font-semibold text-slate-200 hover:bg-slate-800"
                    >
                        Menu
                    </button>
                </div>

                <nav data-mobile-menu-panel class="hidden lg:block px-3 py-4 space-y-1" aria-label="Admin sections">
                    @foreach ($navItems as $item)
                        @continue(! $item['visible'])
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <span>{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold bg-rose-500 text-white tabular-nums">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="hidden lg:block p-4 border-t border-slate-800 space-y-3">
                <div class="rounded-xl bg-slate-800/70 p-3">
                    <div class="text-xs font-semibold text-white truncate">{{ $currentUser->name }}</div>
                    <div class="text-[11px] text-slate-400 truncate">{{ $currentUser->email }}</div>
                    <span class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                        {{ $currentUser->roleLabel() }}
                    </span>
                </div>

                <div class="flex flex-col gap-1.5 text-xs">
                    <a href="{{ route('admin.profile') }}" class="px-3 py-1.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition">
                        Profile &amp; Password
                    </a>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition">
                        View Public Site ↗
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-1.5 rounded-lg text-rose-300 hover:bg-rose-500/10 hover:text-rose-200 transition cursor-pointer">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="bg-white border-b border-slate-200 px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 truncate">
                    @yield('heading', 'Admin Operations')
                </h1>

                <div class="flex items-center gap-3 text-xs">
                    <a href="{{ route('admin.profile') }}" class="lg:hidden font-semibold text-slate-700 hover:text-indigo-700">
                        {{ $currentUser->name }}
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}" class="lg:hidden">
                        @csrf
                        <button type="submit" class="font-semibold text-rose-600">Sign Out</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-5 sm:p-8 max-w-7xl w-full mx-auto space-y-6">
                @if (session('admin_status'))
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('admin_status') }}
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
</body>
</html>
