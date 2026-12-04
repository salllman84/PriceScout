<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PriceScout — Compare Tech Prices Across 12 Stores')</title>
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <meta name="description" content="@yield('meta_description', 'Compare consumer tech prices across 12 Pakistani and international online stores — PC components, laptops, mobile phones, tablets, and accessories sorted lowest first in PKR.')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <meta property="og:site_name" content="PriceScout">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'PriceScout — Compare Tech Prices Across 12 Stores')">
    <meta property="og:description" content="@yield('meta_description', 'Compare consumer tech prices across 12 Pakistani and international online stores — PC components, laptops, mobile phones, tablets, and accessories sorted lowest first in PKR.')">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif
    @php
        $appSettings = $siteSettings ?? app(\App\Services\SiteSettingsService::class);
        $gscCode = $appSettings->searchConsoleVerificationCode();
        $ga4Id = $appSettings->ga4MeasurementId();
    @endphp
    @if ($gscCode)
        <meta name="google-site-verification" content="{{ $gscCode }}">
    @endif
    @if ($ga4Id)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4Id) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @js($ga4Id));
        </script>
    @endif
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 font-sans antialiased">
    @if ($appSettings->announcementEnabled())
        <div class="bg-indigo-700 text-white text-xs sm:text-sm py-2 px-4 text-center" role="region" aria-label="Announcement">
            @if ($announcementUrl = $appSettings->announcementUrl())
                <a href="{{ $announcementUrl }}" class="font-medium hover:underline underline-offset-2">
                    {{ $appSettings->announcementText() }}
                </a>
            @else
                <span class="font-medium">{{ $appSettings->announcementText() }}</span>
            @endif
        </div>
    @endif

    @php
        $isHome = request()->routeIs('home');
        $navDepartments = $headerDepartments ?? [];
        $currentSearchQuery = trim((string) request()->query('q', ''));
    @endphp

    {{-- Sticky Production Header --}}
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/90">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-2 xl:gap-3">
            {{-- Left: PriceScout Brand --}}
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 whitespace-nowrap shrink-0">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white shadow-xs" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                    </svg>
                </span>
                <span class="text-xl font-bold tracking-tight text-slate-900">
                    Price<span class="text-indigo-600">Scout</span>
                </span>
            </a>

            {{-- Center: Strictly the 5 Parent Departments --}}
            <nav class="hidden lg:flex items-center gap-0.5 xl:gap-1 min-w-0 shrink-0" aria-label="Tech departments">
                @foreach ($navDepartments as $dept)
                    @php
                        $isActiveDept = request()->is('department/'.$dept['slug']);
                    @endphp
                    <div class="relative group/nav shrink-0">
                        <a
                            href="{{ $dept['url'] }}"
                            class="inline-flex items-center gap-1 px-2 xl:px-2.5 py-1.5 rounded-xl text-[13px] xl:text-sm font-semibold whitespace-nowrap shrink-0 transition {{ $isActiveDept ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:text-indigo-700 hover:bg-slate-50' }}"
                        >
                            <span>{{ $dept['label'] }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-400 group-hover/nav:text-indigo-600 transition shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </a>

                        @if (! empty($dept['items']))
                            <div class="hidden group-hover/nav:block group-focus-within/nav:block absolute left-0 top-full pt-2 z-40">
                                <div class="{{ $dept['type'] === 'subcategories' ? 'w-[30rem]' : 'w-72' }} rounded-2xl bg-white border border-slate-200 shadow-lg p-3">
                                    <div class="px-2 pb-2 mb-2 border-b border-slate-100 flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                            {{ $dept['type'] === 'subcategories' ? $dept['label'].' Categories' : 'Top '.$dept['label'].' Brands' }}
                                        </span>
                                        <a href="{{ $dept['url'] }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                            View all →
                                        </a>
                                    </div>

                                    <div class="{{ $dept['type'] === 'subcategories' ? 'grid grid-cols-2 gap-1' : 'space-y-1' }}">
                                        @foreach ($dept['items'] as $sub)
                                            <a
                                                href="{{ $sub['url'] }}"
                                                class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl text-xs sm:text-sm text-slate-700 hover:bg-indigo-50/70 hover:text-indigo-700 transition"
                                            >
                                                <span class="flex items-center gap-2 min-w-0">
                                                    @if ($dept['type'] === 'subcategories')
                                                        <x-category-icon :category="$sub['slug']" class="w-4 h-4 text-slate-400 shrink-0" />
                                                    @endif
                                                    <span class="truncate font-medium">{{ $sub['label'] }}</span>
                                                </span>
                                                <span class="text-[11px] font-medium text-slate-400 tabular-nums shrink-0">
                                                    {{ number_format($sub['count']) }}
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </nav>

            {{-- Right: Subtle Deals Link, Compact Search on Inner Pages + Mobile Menu Button --}}
            <div class="flex items-center gap-1.5 xl:gap-2 flex-1 lg:flex-initial justify-end min-w-0 shrink-0">
                <a
                    href="{{ route('deals') }}"
                    class="hidden sm:inline-flex items-center gap-1 px-2 xl:px-2.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition shrink-0 {{ request()->routeIs('deals') ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800' }}"
                >
                    <span aria-hidden="true">↓</span>
                    <span>Deals</span>
                </a>
                <a
                    href="{{ route('wholesale.index') }}"
                    class="hidden sm:inline-flex items-center px-2 xl:px-2.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition shrink-0 {{ request()->routeIs('wholesale.*', 'order.track*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'text-indigo-700 hover:bg-indigo-50 hover:text-indigo-800' }}"
                >
                    Wholesale
                </a>

                @unless ($isHome)
                    <form
                        action="{{ route('search') }}"
                        method="GET"
                        role="search"
                        data-autocomplete-form
                        class="hidden sm:block relative flex-1 max-w-xs lg:w-44 xl:w-60 shrink-0"
                    >
                        <div class="flex items-center bg-slate-50 rounded-xl border border-slate-200 focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                            <span class="pl-2.5 pr-1.5 text-slate-400 pointer-events-none" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                                </svg>
                            </span>
                            <input
                                type="search"
                                name="q"
                                value="{{ $currentSearchQuery }}"
                                autocomplete="off"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                placeholder="Search products or budgets…"
                                aria-label="Search products or budgets"
                                class="w-full min-h-[38px] py-1 pr-2 text-sm text-slate-900 placeholder:text-slate-400 bg-transparent focus:outline-none"
                            >
                            <button
                                type="submit"
                                class="mr-1 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition cursor-pointer shrink-0"
                            >
                                Go
                            </button>
                        </div>

                        <div
                            data-autocomplete-dropdown
                            role="listbox"
                            class="hidden absolute right-0 sm:left-0 mt-1.5 w-80 sm:w-96 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden z-50"
                        ></div>
                    </form>
                @endunless

                <button
                    type="button"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-label="Toggle navigation menu"
                    class="lg:hidden inline-flex items-center justify-center min-h-[40px] min-w-[40px] rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Responsive Mobile Navigation Drawer --}}
        <div data-mobile-menu-panel class="hidden lg:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3 max-h-[80vh] overflow-y-auto">
            @unless ($isHome)
                <form action="{{ route('search') }}" method="GET" role="search" data-autocomplete-form class="relative sm:hidden">
                    <div class="flex gap-2 bg-slate-50 p-1.5 rounded-xl border border-slate-200">
                        <input
                            type="search"
                            name="q"
                            value="{{ $currentSearchQuery }}"
                            autocomplete="off"
                            aria-autocomplete="list"
                            aria-expanded="false"
                            placeholder="Search products or budgets…"
                            aria-label="Search products or budgets"
                            class="flex-1 min-h-[40px] px-2.5 text-sm text-slate-900 bg-transparent focus:outline-none"
                        >
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">
                            Search
                        </button>
                    </div>
                    <div
                        data-autocomplete-dropdown
                        role="listbox"
                        class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden z-50"
                    ></div>
                </form>
            @endunless

            <div class="space-y-1">
                <a
                    href="{{ route('deals') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50/70 text-sm font-semibold text-emerald-800 hover:bg-emerald-100/80 transition"
                >
                    <span>↓ Price Drops &amp; Deals</span>
                    <span class="text-xs font-medium text-emerald-700">View →</span>
                </a>

                @foreach ($navDepartments as $dept)
                    @php
                        $submenuId = 'mobile-dept-'.$dept['slug'];
                    @endphp
                    <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                        <div class="flex items-center justify-between bg-slate-50/70 px-3 py-2">
                            <a href="{{ $dept['url'] }}" class="text-sm font-semibold text-slate-900 hover:text-indigo-700">
                                {{ $dept['label'] }}
                            </a>
                            @if (! empty($dept['items']))
                                <button
                                    type="button"
                                    data-mobile-dept-toggle="{{ $submenuId }}"
                                    aria-expanded="false"
                                    class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-200/60 transition cursor-pointer"
                                    aria-label="Expand {{ $dept['label'] }}"
                                >
                                    <svg data-chevron xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                            @endif
                        </div>

                        @if (! empty($dept['items']))
                            <div id="{{ $submenuId }}" class="hidden bg-white px-3 py-2 grid grid-cols-2 gap-1.5 border-t border-slate-100">
                                @foreach ($dept['items'] as $sub)
                                    <a href="{{ $sub['url'] }}" class="flex items-center justify-between gap-1 px-2 py-1 rounded-lg text-xs text-slate-700 hover:bg-indigo-50 hover:text-indigo-700">
                                        <span class="truncate">{{ $sub['label'] }}</span>
                                        <span class="text-[11px] text-slate-400 tabular-nums">{{ number_format($sub['count']) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-3">
                    <a href="{{ route('wholesale.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-800">Wholesale</a>
                    <a href="{{ route('order.track') }}" class="text-sm font-medium text-slate-600 hover:text-indigo-700">Track Order</a>
                    <a href="{{ route('guides.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-800">Buying Guides</a>
                    <a href="{{ route('compare.index') }}" class="text-sm font-medium text-slate-600 hover:text-indigo-700">Compare</a>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 flex flex-col">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200/80 bg-white py-5 px-4">
        @php
            $footerStoreCount = max(0, (int) ($activeStoreCount ?? 0));
        @endphp
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p class="font-medium text-slate-600">
                PriceScout — {{ $footerStoreCount > 0 ? 'Compare Tech Prices Across '.number_format($footerStoreCount).' '.\Illuminate\Support\Str::plural('Online Store', $footerStoreCount) : 'Compare Tech Prices Across Verified Online Stores' }}
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('deals') }}" class="font-medium text-emerald-700 hover:text-emerald-800 transition">Price Drops</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('wholesale.index') }}" class="font-medium text-indigo-700 hover:text-indigo-800 transition">Wholesale</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('order.track') }}" class="font-medium text-slate-700 hover:text-indigo-700 transition">Track Order</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('guides.index') }}" class="font-medium text-indigo-700 hover:text-indigo-800 transition">Buying Guides</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('compare.index') }}" class="font-medium text-slate-700 hover:text-indigo-700 transition">Compare</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('partners.public') }}" class="font-medium text-indigo-700 hover:text-indigo-800 transition">Partner With Us</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('trust.about') }}" class="font-medium text-slate-600 hover:text-indigo-700 transition">About</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('trust.privacy') }}" class="font-medium text-slate-600 hover:text-indigo-700 transition">Privacy</a>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <a href="{{ route('trust.warranty') }}" class="font-medium text-slate-600 hover:text-indigo-700 transition">Warranty &amp; Returns</a>
            </div>
        </div>
    </footer>

    @if (request()->routeIs('wholesale.*') && ! request()->routeIs('wholesale.bag*'))
        <div data-wholesale-bag-bar class="hidden fixed bottom-4 right-4 z-40">
            <a
                href="{{ route('wholesale.bag') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xl border border-indigo-400/50 transition"
            >
                <span>Wholesale Bag (<span data-wholesale-bag-count>0</span>)</span>
                <span aria-hidden="true">→</span>
            </a>
        </div>
    @endif

    <div data-compare-tray class="hidden fixed bottom-3 inset-x-0 z-40 px-4 pointer-events-none">
        <div class="max-w-4xl mx-auto pointer-events-auto bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700/80 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-300 shrink-0">
                    Compare (<span data-compare-tray-count>0/4</span>)
                </span>
                <div data-compare-tray-items class="flex items-center gap-1.5 overflow-x-auto pb-0.5"></div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" data-compare-tray-clear class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-300 hover:text-white hover:bg-slate-800 transition cursor-pointer">
                    Clear
                </button>
                <a href="{{ route('compare.index') }}" data-compare-tray-go class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-xs font-semibold text-white transition shadow-sm">
                    Compare Now →
                </a>
            </div>
        </div>
    </div>
</body>
</html>
