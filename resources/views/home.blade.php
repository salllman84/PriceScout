@extends('layouts.app')

@section('title', 'PriceScout — Compare Computer Accessory Prices')

@section('content')
<div class="flex-1 flex flex-col">
    {{-- Hero Section --}}
    <section class="bg-white border-b border-slate-200/80 px-4 pt-12 pb-10 sm:pt-16 sm:pb-12">
        <div class="w-full max-w-3xl mx-auto text-center">
            <div class="inline-flex items-center justify-center gap-2.5 mb-3">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-600 text-white shadow-xs" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                    </svg>
                </span>
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                    Price<span class="text-indigo-600">Scout</span>
                </h1>
            </div>

            <p class="text-base sm:text-lg text-slate-600 mb-6">
                Compare computer accessory prices across Pakistani &amp; international stores—sorted lowest first.
            </p>

            @if (! $hasPriceData)
                <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    We're updating our price data. Please try again shortly.
                </div>
            @endif

            {{-- Prominent Centered Search Bar --}}
            <form action="{{ route('search') }}" method="GET" role="search" class="w-full">
                <div class="flex flex-col sm:flex-row gap-2.5 bg-slate-50 p-2 rounded-2xl border border-slate-200 shadow-sm focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                    <div class="relative flex-1 flex items-center">
                        <span class="pl-3 pr-2 text-slate-400 pointer-events-none" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                            </svg>
                        </span>
                        <input
                            type="search"
                            name="q"
                            autofocus
                            placeholder="Search products or budgets… e.g., headset under 5000, Logitech H111, 8BitDo"
                            aria-label="Search products or budgets"
                            class="w-full min-h-[44px] py-2 pr-3 text-base text-slate-900 placeholder:text-slate-400 bg-transparent focus:outline-none"
                        >
                    </div>
                    <button
                        type="submit"
                        class="min-h-[44px] px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-semibold text-base transition cursor-pointer shrink-0"
                    >
                        Search
                    </button>
                </div>
            </form>

            {{-- Quick-Search Chips --}}
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                <span class="text-xs font-medium text-slate-500 mr-1">Try:</span>
                @foreach ($quickSearches as $suggestion)
                    <a
                        href="{{ route('search', ['q' => $suggestion]) }}"
                        class="inline-flex items-center px-3 py-1.5 rounded-full text-xs sm:text-sm font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60 transition"
                    >
                        {{ $suggestion }}
                    </a>
                @endforeach
            </div>

            {{-- Live Catalog Counter --}}
            <p class="mt-6 text-xs sm:text-sm text-slate-500 tabular-nums">
                <span class="font-semibold text-slate-700">{{ number_format($stats['listings']) }}</span> listings
                <span class="mx-1.5 text-slate-300">·</span>
                <span class="font-semibold text-slate-700">{{ number_format($stats['products']) }}</span> products
                <span class="mx-1.5 text-slate-300">·</span>
                <span class="font-semibold text-slate-700">{{ $stats['stores'] }}</span> stores
                <span class="mx-1.5 text-slate-300">·</span>
                <span class="font-semibold text-indigo-600">{{ number_format($stats['multi_store']) }}</span> multi-store comparisons
            </p>
        </div>
    </section>

    <div class="max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-10">
        {{-- Browse by Category Grid --}}
        <section aria-labelledby="categories-heading">
            <div class="flex items-center justify-between mb-4">
                <h2 id="categories-heading" class="text-lg sm:text-xl font-bold text-slate-900">
                    Browse by Category
                </h2>
                <a href="{{ route('search', ['multi_store' => '1']) }}" class="text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                    View all comparisons →
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                @foreach ($categories as $category)
                    <a
                        href="{{ $category['url'] }}"
                        class="group flex items-center gap-3 p-3.5 rounded-2xl bg-white border border-slate-200 hover:border-indigo-300 hover:shadow-xs transition"
                    >
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 text-slate-600 group-hover:bg-indigo-50 group-hover:text-indigo-600 transition shrink-0">
                            <x-category-icon :category="$category['slug']" class="w-5 h-5" />
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 group-hover:text-indigo-700 truncate">
                                {{ $category['label'] }}
                            </div>
                            <div class="text-xs text-slate-500 tabular-nums">
                                {{ number_format($category['count']) }} items
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Shop by Budget --}}
        <section aria-labelledby="budget-heading">
            <h2 id="budget-heading" class="text-lg sm:text-xl font-bold text-slate-900 mb-4">
                Shop by Budget
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach ($budgetPresets as $preset)
                    <a
                        href="{{ $preset['url'] }}"
                        class="group flex flex-col justify-between p-4 rounded-2xl bg-white border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/30 transition"
                    >
                        <div class="text-sm font-semibold text-slate-900 group-hover:text-emerald-800">
                            {{ $preset['label'] }}
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ $preset['sub'] }}</span>
                            <span class="font-semibold text-emerald-700">→</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Top Multi-Store Deals --}}
        @if ($topDeals->isNotEmpty())
            <section aria-labelledby="deals-heading">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 id="deals-heading" class="text-lg sm:text-xl font-bold text-slate-900">
                            Top Multi-Store Comparisons
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500">
                            Products sold across 3 or more stores with the biggest price differences.
                        </p>
                    </div>
                    <a href="{{ route('search', ['multi_store' => '1', 'sort' => 'stores_desc']) }}" class="text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 shrink-0">
                        Most compared →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($topDeals as $deal)
                        @php
                            $product = $deal['product'];
                            $title = $product->displayTitle();
                        @endphp
                        <a
                            href="{{ $deal['url'] }}"
                            class="group flex flex-col bg-white rounded-2xl border border-slate-200 hover:border-indigo-300 hover:shadow-sm overflow-hidden transition"
                        >
                            <div class="h-36 bg-slate-50 border-b border-slate-100 flex items-center justify-center p-3 overflow-hidden relative">
                                @if ($deal['image_url'])
                                    <img
                                        src="{{ $deal['image_url'] }}"
                                        alt="{{ $title }}"
                                        loading="lazy"
                                        class="max-h-full max-w-full object-contain group-hover:scale-105 transition"
                                        onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                                    >
                                @endif
                                <div class="{{ $deal['image_url'] ? 'hidden' : '' }} text-slate-300" aria-hidden="true">
                                    <x-category-icon :category="$product->category" class="w-10 h-10" />
                                </div>

                                <span class="absolute top-2.5 left-2.5 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-600 text-white">
                                    {{ $deal['store_count'] }} stores
                                </span>

                                <span class="absolute top-2.5 right-2.5 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Save Rs. {{ number_format($deal['savings_pkr'], 0) }}
                                </span>
                            </div>

                            <div class="p-4 flex-1 flex flex-col justify-between gap-2">
                                <h3 class="text-sm font-semibold text-slate-900 group-hover:text-indigo-700 line-clamp-2 leading-snug">
                                    {{ $title }}
                                </h3>

                                <div>
                                    <div class="text-base font-bold text-emerald-700 tabular-nums">
                                        Rs. {{ number_format($deal['min_pkr'], 0) }}
                                    </div>
                                    <div class="text-xs text-slate-500 truncate">
                                        Lowest at {{ $deal['cheapest_store'] }}
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 8 Active Stores Strip --}}
        @if ($stores->isNotEmpty())
            <section class="pt-6 border-t border-slate-200/80 text-center" aria-label="Supported stores">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400 mb-3">
                    Comparing prices across {{ $stores->count() }} active stores
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    @foreach ($stores as $store)
                        <a
                            href="{{ route('search', ['store' => $store->slug]) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200/80 hover:border-indigo-300 text-xs font-medium text-slate-700 transition"
                        >
                            <span>{{ $store->name }}</span>
                            <span class="text-[11px] font-semibold text-slate-400">
                                {{ $store->currency === 'PKR' ? 'PKR' : $store->currency.' → PKR' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
