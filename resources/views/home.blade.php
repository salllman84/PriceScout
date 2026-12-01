@extends('layouts.app')

@section('title', 'PriceScout — Compare Tech Prices Across 12 Stores')
@section('canonical_url', route('home'))
@section('meta_description', 'Compare consumer tech prices across '.number_format($stats['products']).' products from '.$stats['stores'].' Pakistani and UK stores — PC parts, laptops, mobiles, tablets & accessories sorted lowest first in PKR.')

@section('content')
<div class="flex-1 flex flex-col">
    {{-- Hero Section --}}
    <section class="bg-white border-b border-slate-200/80 px-4 pt-10 pb-10 sm:pt-14 sm:pb-12">
        <div class="w-full max-w-3xl mx-auto text-center">
            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                Compare Tech Prices Across <span class="text-indigo-600">{{ $stats['stores'] }} Stores</span>
            </h1>

            <p class="mt-3 text-base sm:text-lg text-slate-600">
                Compare tech prices across 12 Pakistani &amp; international stores — PC parts, laptops, mobiles, tablets &amp; accessories
            </p>

            @if (! $hasPriceData)
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    We're updating our price data. Please try again shortly.
                </div>
            @endif

            {{-- Prominent Centered Search Bar with Live Autocomplete --}}
            <form action="{{ route('search') }}" method="GET" role="search" data-autocomplete-form class="mt-6 w-full relative">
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
                            autocomplete="off"
                            aria-autocomplete="list"
                            aria-expanded="false"
                            placeholder="Search products or budgets… e.g., RTX 4060, iPhone 16, headset under 5000"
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

                <div
                    data-autocomplete-dropdown
                    role="listbox"
                    class="hidden text-left absolute left-0 right-0 mt-2 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden z-40"
                ></div>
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

    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-12">
        {{-- Shop by Budget Strip --}}
        <section aria-labelledby="budget-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h2 id="budget-heading" class="text-lg sm:text-xl font-bold text-slate-900">
                    Shop by Budget
                </h2>
                <a href="{{ route('deals') }}" class="text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
                    ↓ Latest Price Drops &amp; Deals →
                </a>
            </div>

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

        <x-ad-slot slot="home-mid" />

        {{-- 5 Parent Category Showcase Sections --}}
        @foreach ($departments as $dept)
            <section aria-labelledby="dept-{{ $dept['slug'] }}">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-4">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h2 id="dept-{{ $dept['slug'] }}" class="text-xl sm:text-2xl font-bold text-slate-900">
                                {{ $dept['label'] }}
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 tabular-nums">
                                {{ number_format($dept['product_count']) }} products
                            </span>
                        </div>

                        @if (! empty($dept['items']))
                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                @foreach (array_slice($dept['items'], 0, 7) as $pill)
                                    <a
                                        href="{{ $pill['url'] }}"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/50 transition"
                                    >
                                        <span>{{ $pill['label'] }}</span>
                                        <span class="text-[11px] text-slate-400 tabular-nums">{{ number_format($pill['count']) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <a
                        href="{{ $dept['url'] }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-700 shrink-0 self-start md:self-auto"
                    >
                        <span>View all {{ $dept['label'] }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                @if (! empty($dept['products']))
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach ($dept['products'] as $deal)
                            <x-showcase-card :deal="$deal" />
                        @endforeach
                    </div>
                @else
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                        No products currently listed under {{ $dept['label'] }}.
                    </div>
                @endif
            </section>
        @endforeach

        {{-- 12 Active Stores Strip --}}
        @if (! empty($stores))
            <section class="pt-6 border-t border-slate-200/80 text-center" aria-label="Supported stores">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400 mb-3">
                    Comparing prices across {{ count($stores) }} active stores
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2.5">
                    @foreach ($stores as $store)
                        <a
                            href="{{ route('search', ['store' => $store['slug']]) }}"
                            class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 hover:border-indigo-300 hover:shadow-xs transition"
                        >
                            <x-store-badge :store="$store" size="sm" :show-currency="true" name-class="text-xs font-medium text-slate-700" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
