@extends('layouts.app')

@section('title', ($query !== '' ? $query.' — ' : '').'Compare Prices | PriceScout')

@section('content')
{{-- Sticky Search Header --}}
<header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 shrink-0 self-start sm:self-auto">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
            </span>
            <span class="text-xl font-bold tracking-tight text-slate-900">
                Price<span class="text-indigo-600">Scout</span>
            </span>
        </a>

        <form action="{{ route('search') }}" method="GET" role="search" class="flex-1 flex gap-2">
            @if ($sort !== 'price_asc')
                <input type="hidden" name="sort" value="{{ $sort }}">
            @endif
            @if ($onlyMultiStore)
                <input type="hidden" name="multi_store" value="1">
            @endif
            <div class="relative flex-1 flex items-center bg-slate-50 rounded-xl border border-slate-200 focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                <span class="pl-3 pr-2 text-slate-400 pointer-events-none" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                    </svg>
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Search products or budgets… e.g., headset under 5000"
                    aria-label="Search products or budgets"
                    class="w-full min-h-[44px] py-1.5 pr-3 text-base text-slate-900 placeholder:text-slate-400 bg-transparent focus:outline-none"
                >
            </div>
            <button
                type="submit"
                class="min-h-[44px] px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition cursor-pointer shrink-0"
            >
                Search
            </button>
        </form>
    </div>
</header>

<div class="max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex-1">
    {{-- Responsive Filter Bar --}}
    <form action="{{ route('search') }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-xs">
        @if ($keywords !== '')
            <input type="hidden" name="q" value="{{ $keywords }}">
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            {{-- Category Select --}}
            <div>
                <label for="filter-category" class="block text-xs font-medium text-slate-500 mb-1">Category</label>
                <select
                    id="filter-category"
                    name="category"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">All Categories</option>
                    @foreach ($categories as $slug => $meta)
                        <option value="{{ $slug }}" @selected($activeCategory === $slug)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Max Budget PKR --}}
            <div>
                <label for="filter-max-price" class="block text-xs font-medium text-slate-500 mb-1">Max Budget (Rs.)</label>
                <input
                    id="filter-max-price"
                    type="number"
                    name="max_price"
                    min="1"
                    step="100"
                    value="{{ $activeMaxPrice !== null ? (int) round($activeMaxPrice) : '' }}"
                    placeholder="e.g. 5000"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            {{-- Brand Select --}}
            <div>
                <label for="filter-brand" class="block text-xs font-medium text-slate-500 mb-1">Brand</label>
                <select
                    id="filter-brand"
                    name="brand"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">All Brands</option>
                    @foreach ($brands as $brandName)
                        <option value="{{ $brandName }}" @selected($activeBrand === $brandName)>{{ $brandName }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Store Select --}}
            <div>
                <label for="filter-store" class="block text-xs font-medium text-slate-500 mb-1">Store</label>
                <select
                    id="filter-store"
                    name="store"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">All Stores</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->slug }}" @selected($activeStore === $store->slug)>{{ $store->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Sort Select --}}
            <div>
                <label for="filter-sort" class="block text-xs font-medium text-slate-500 mb-1">Sort By</label>
                <select
                    id="filter-sort"
                    name="sort"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    <option value="stores_desc" @selected($sort === 'stores_desc')>Most Compared Stores</option>
                </select>
            </div>

            {{-- Apply Button --}}
            <div class="flex items-end">
                <button
                    type="submit"
                    class="w-full min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer"
                >
                    Apply Filters
                </button>
            </div>
        </div>

        {{-- Budget Presets & Multi-store Toggle --}}
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-xs font-medium text-slate-500 mr-1">Quick budget:</span>
                @foreach ([2000 => '≤ 2,000', 5000 => '≤ 5,000', 10000 => '≤ 10,000'] as $limit => $label)
                    <a
                        href="{{ route('search', array_filter(['q' => $keywords !== '' ? $keywords : null, 'category' => $activeCategory, 'brand' => $activeBrand, 'store' => $activeStore, 'multi_store' => $onlyMultiStore ? '1' : null, 'sort' => $sort !== 'price_asc' ? $sort : null, 'max_price' => $limit])) }}"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium border transition {{ $activeMaxPrice !== null && (int) round($activeMaxPrice) === $limit ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-300 hover:text-emerald-700' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-medium text-slate-700 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="multi_store"
                    value="1"
                    @checked($onlyMultiStore)
                    onchange="this.form.submit()"
                    class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                >
                <span>Compare 2+ stores only</span>
            </label>
        </div>
    </form>

    {{-- Removable Active Filter Chips --}}
    @if ($activeFilters !== [])
        <div class="flex flex-wrap items-center gap-2 mb-5">
            <span class="text-xs font-medium text-slate-500">Active filters:</span>
            @foreach ($activeFilters as $chip)
                <a
                    href="{{ $chip['remove_url'] }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-800 border border-indigo-200 hover:bg-indigo-100 transition"
                >
                    <span>{{ $chip['label'] }}</span>
                    <span aria-hidden="true" class="font-bold">×</span>
                </a>
            @endforeach

            <a href="{{ $resetUrl }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 ml-1 underline underline-offset-2">
                Reset Filters
            </a>
        </div>
    @endif

    @if (! $hasPriceData)
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <h1 class="text-lg font-semibold text-slate-900">Price Data Unavailable</h1>
            <p class="mt-2 text-sm text-slate-600">
                We're updating our price data. Please try again shortly.
            </p>
        </div>
    @elseif ($products === null)
        {{-- Empty Criteria Prompt --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-10 text-center">
            <h1 class="text-lg font-semibold text-slate-900">What accessory are you looking for?</h1>
            <p class="mt-2 text-sm text-slate-600">
                Type a product, budget (like <span class="font-medium text-slate-800">headset under 5000</span>), or choose a filter above.
            </p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                @foreach ($quickSearches as $suggestion)
                    <a
                        href="{{ route('search', ['q' => $suggestion]) }}"
                        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-sm font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60 transition"
                    >
                        {{ $suggestion }}
                    </a>
                @endforeach
            </div>
        </div>
    @elseif ($products->total() > 0)
        {{-- Results Summary & Sort Toggle --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <p class="text-sm text-slate-600 break-words min-w-0">
                <span class="font-semibold text-slate-900">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                found
                @if ($query !== '')
                    for <span class="font-semibold text-slate-900">“{{ $query }}”</span>
                @endif
            </p>

            <div class="inline-flex flex-wrap items-center rounded-xl bg-white border border-slate-200 p-1 self-start sm:self-auto" role="group" aria-label="Sort by">
                @php
                    $baseSortParams = request()->except(['sort', 'page']);
                @endphp
                <a
                    href="{{ route('search', array_merge($baseSortParams, ['sort' => 'price_asc'])) }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'price_asc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Price: Low to High
                </a>
                <a
                    href="{{ route('search', array_merge($baseSortParams, ['sort' => 'price_desc'])) }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'price_desc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Price: High to Low
                </a>
                <a
                    href="{{ route('search', array_merge($baseSortParams, ['sort' => 'stores_desc'])) }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'stores_desc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Most Compared
                </a>
            </div>
        </div>

        {{-- Product Comparison Cards --}}
        <div class="space-y-5">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        {{-- Pagination --}}
        @if ($products->hasPages())
            <div class="mt-8">
                {{ $products->links() }}
            </div>
        @endif
    @else
        {{-- Redesigned No-Results State --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-indigo-50 text-indigo-500 mb-5" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35zM8.25 10.5h4.5" />
                </svg>
            </div>

            <h1 class="text-xl font-bold text-slate-900 break-words">
                @if ($query !== '')
                    No products found for “{{ $query }}”
                @else
                    No products matched your selected filters
                @endif
            </h1>

            <p class="mt-2 text-sm text-slate-600 max-w-lg mx-auto">
                Try broadening your budget, removing a filter, or browsing one of the categories below.
            </p>

            {{-- Context-Aware Recovery Actions --}}
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                @if ($activeMaxPrice !== null)
                    <a
                        href="{{ $removeBudgetUrl }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition"
                    >
                        Remove Rs. {{ number_format($activeMaxPrice, 0) }} budget limit
                    </a>
                @endif

                @if ($activeFilters !== [])
                    <a
                        href="{{ $resetUrl }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition"
                    >
                        Clear all filters
                    </a>
                @endif

                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold transition"
                >
                    Back to Home
                </a>
            </div>

            {{-- Category & Popular Search Chips --}}
            <div class="mt-8 pt-6 border-t border-slate-100 space-y-4">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="text-xs font-medium text-slate-500 mr-1">Categories:</span>
                    @foreach ($categories as $slug => $meta)
                        <a
                            href="{{ route('search', ['category' => $slug]) }}"
                            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition"
                        >
                            {{ $meta['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="text-xs font-medium text-slate-500 mr-1">Popular searches:</span>
                    @foreach ($quickSearches as $suggestion)
                        <a
                            href="{{ route('search', ['q' => $suggestion]) }}"
                            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-indigo-50/70 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 transition"
                        >
                            {{ $suggestion }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
