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
        $baseRole = $currentUser->baseRoleProfile();
        $activeRole = $currentUser->roleProfile();
        $isPreviewing = $currentUser->isImpersonatingRole();
        $navGroups = $activeRole->groupedNavigation();
        $badgeCounts = [
            'open_reports' => (int) ($openReportsCount ?? 0),
        ];
    @endphp

    <div class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col">
        @if ($isPreviewing)
            <div class="shrink-0 bg-amber-400 text-slate-950 px-5 sm:px-8 py-2.5 flex flex-wrap items-center justify-between gap-3 border-b border-amber-500">
                <div class="text-xs sm:text-sm font-semibold">
                    Previewing as {{ $activeRole->label() }} — Permissions, widgets, and sidebar reflect {{ $activeRole->label() }} access only.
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
            {{-- Dark Operations Sidebar driven purely by polymorphic StaffRoleInterface::navigation() --}}
            <aside class="w-full lg:w-64 shrink-0 bg-slate-900 text-slate-100 flex flex-col lg:h-full lg:overflow-hidden">
                <div class="px-5 h-16 shrink-0 flex items-center justify-between border-b border-slate-800">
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

                <div class="lg:flex-1 lg:min-h-0 lg:overflow-y-auto overscroll-contain sidebar-scroll flex flex-col justify-between">
                    <nav data-mobile-menu-panel class="hidden lg:block px-3 py-4 space-y-5" aria-label="Admin sections">
                        @foreach ($navGroups as $group)
                            <div class="space-y-1">
                                <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    {{ $group['label'] }}
                                </div>
                                @foreach ($group['items'] as $item)
                                    @php
                                        $isActive = request()->routeIs(...$item['active_patterns']);
                                        $badgeKey = $item['badge_key'] ?? null;
                                        $badgeCount = $badgeKey ? ($badgeCounts[$badgeKey] ?? 0) : 0;
                                    @endphp
                                    <a
                                        href="{{ route($item['route']) }}"
                                        class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-sm font-medium transition {{ $isActive ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                    >
                                        <span>{{ $item['label'] }}</span>
                                        @if ($badgeCount > 0)
                                            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold bg-rose-500 text-white tabular-nums">
                                                {{ $badgeCount }}
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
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

                        @if ($baseRole->can('roles.impersonate'))
                            <form method="POST" action="{{ route('admin.impersonate.start') }}" class="rounded-xl bg-slate-800/50 border border-slate-700/70 p-2.5 space-y-2">
                                @csrf
                                <label for="impersonate-role" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    Preview Role / Portal
                                </label>
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <select
                                            id="impersonate-role"
                                            name="role"
                                            class="flex-1 min-h-[30px] px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 text-xs text-slate-100 focus:outline-none"
                                        >
                                            @foreach (\App\Domain\Roles\StaffRoleFactory::previewableRoles() as $previewRole)
                                                <option value="{{ $previewRole->key() }}" @selected($activeRole->key() === $previewRole->key())>
                                                    {{ $previewRole->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-[11px] font-bold cursor-pointer">
                                            Go
                                        </button>
                                    </div>
                                    <select
                                        name="store_id"
                                        aria-label="Store for merchant preview"
                                        class="w-full min-h-[28px] px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 text-[11px] text-slate-300 focus:outline-none"
                                    >
                                        <option value="">Select store (if Merchant)...</option>
                                        @foreach (($impersonationStores ?? collect()) as $impStore)
                                            <option value="{{ $impStore->id }}" @selected((int) session('admin_impersonated_store_id') === (int) $impStore->id)>
                                                {{ $impStore->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </form>
                        @endif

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
                </div>
            </aside>

            {{-- Independently Scrollable Right Content Pane --}}
            <div class="flex-1 min-w-0 lg:h-full lg:overflow-y-auto overscroll-contain flex flex-col">
                <header class="shrink-0 lg:sticky lg:top-0 lg:z-10 bg-white/95 backdrop-blur-xs border-b border-slate-200 px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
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
    </div>
</body>
</html>
