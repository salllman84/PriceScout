@extends('layouts.app')

@section('title', $pageTitle)
@section('canonical_url', $canonicalUrl)
@section('meta_description', $metaDescription)

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex-1">
    {{-- Breadcrumb --}}
    <nav class="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-500 mb-4" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        @if ($lockedBudget !== null)
            <a href="{{ route('department.show', ['department' => $departmentSlug]) }}" class="hover:text-indigo-600 transition">
                {{ $departmentLabel }}
            </a>
            @if ($lockedCategory !== null)
                <span aria-hidden="true">/</span>
                <a href="{{ route('department.show', ['department' => $departmentSlug, 'category' => $lockedCategory]) }}" class="hover:text-indigo-600 transition">
                    {{ config("categories.items.{$lockedCategory}.label") ?? $lockedCategory }}
                </a>
            @endif
            <span aria-hidden="true">/</span>
            <span class="font-medium text-slate-900">Under Rs. {{ number_format($lockedBudget, 0) }}</span>
        @else
            <span class="font-medium text-slate-900">{{ $departmentLabel }}</span>
        @endif
    </nav>

    {{-- Department / Budget Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                {{ $h1Title }}
            </h1>
            <p class="mt-1 text-sm text-slate-600 tabular-nums">
                @if ($lockedBudget !== null)
                    <span class="font-semibold text-slate-800">{{ number_format($products->total()) }}</span>
                    matching {{ \Illuminate\Support\Str::plural('product', $products->total()) }} under Rs. {{ number_format($lockedBudget, 0) }}
                @else
                    <span class="font-semibold text-slate-800">{{ number_format($departmentTotalCount) }}</span> active products in this department
                @endif
            </p>
        </div>
    </div>

    {{-- Subcategory Bar (PC Components & Accessories) or Top Brands Bar (Laptops, Mobiles, Tablets) --}}
    @if (! empty($navItems))
        <div class="mb-6 flex items-center gap-2 overflow-x-auto pb-2" aria-label="{{ $navType === 'subcategories' ? 'Subcategories' : 'Top Brands' }}">
            @php
                $allBaseParams = array_filter([
                    'department' => $departmentSlug,
                    'store' => $activeStore,
                    'pta_status' => $activePtaStatus,
                    'min_price' => $activeMinPrice !== null ? (int) round($activeMinPrice) : null,
                    'max_price' => $lockedBudget === null && $activeMaxPrice !== null ? (int) round($activeMaxPrice) : null,
                    'multi_store' => $onlyMultiStore ? '1' : null,
                    'sort' => $sort !== 'price_asc' ? $sort : null,
                ], fn ($v) => $v !== null && $v !== '');

                $allSelected = $navType === 'subcategories' ? $activeCategory === null : $activeBrand === null;
                $allNavUrl = $lockedBudget !== null
                    ? route('budget.department', array_merge($allBaseParams, ['budget' => $lockedBudget]))
                    : route('department.show', $allBaseParams);
            @endphp

            <a
                href="{{ $allNavUrl }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition shrink-0 {{ $allSelected ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-700' }}"
            >
                <span>All {{ $departmentLabel }}</span>
                <span class="text-[11px] opacity-80 tabular-nums">{{ number_format($departmentTotalCount) }}</span>
            </a>

            @foreach ($navItems as $item)
                @php
                    $isSelected = $navType === 'subcategories'
                        ? $activeCategory === $item['slug']
                        : $activeBrand === $item['slug'];

                    if ($lockedBudget !== null) {
                        if ($navType === 'subcategories') {
                            $itemUrl = route('budget.category', array_merge($allBaseParams, [
                                'category' => $item['slug'],
                                'budget' => $lockedBudget,
                            ]));
                        } elseif ($lockedCategory !== null) {
                            $itemUrl = route('budget.category', array_merge($allBaseParams, [
                                'category' => $lockedCategory,
                                'budget' => $lockedBudget,
                                'brand' => $item['slug'],
                            ]));
                        } else {
                            $itemUrl = route('budget.department', array_merge($allBaseParams, [
                                'budget' => $lockedBudget,
                                'brand' => $item['slug'],
                            ]));
                        }
                    } else {
                        $itemParams = $allBaseParams;
                        $itemParams[$navType === 'subcategories' ? 'category' : 'brand'] = $item['slug'];
                        $itemUrl = route('department.show', $itemParams);
                    }
                @endphp
                <a
                    href="{{ $itemUrl }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-medium border transition shrink-0 {{ $isSelected ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-700' }}"
                >
                    @if ($navType === 'subcategories')
                        <x-category-icon :category="$item['slug']" class="w-4 h-4 {{ $isSelected ? 'text-white' : 'text-slate-400' }}" />
                    @endif
                    <span>{{ $item['label'] }}</span>
                    <span class="text-[11px] {{ $isSelected ? 'text-indigo-100' : 'text-slate-400' }} tabular-nums">{{ number_format($item['count']) }}</span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Filter & Sort Bar --}}
    <form action="{{ $filterActionUrl }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-xs">
        @if ($activeCategory !== null && $lockedCategory === null)
            <input type="hidden" name="category" value="{{ $activeCategory }}">
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $supportsPta ? 'lg:grid-cols-6' : 'lg:grid-cols-5' }} gap-3">
            {{-- Max Budget PKR --}}
            <div>
                <label for="dept-max-price" class="block text-xs font-medium text-slate-500 mb-1">Max Budget (Rs.)</label>
                @if ($lockedBudget !== null)
                    <input
                        id="dept-max-price"
                        type="text"
                        value="Rs. {{ number_format($lockedBudget, 0) }}"
                        readonly
                        disabled
                        class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 text-sm font-semibold text-emerald-800 cursor-not-allowed"
                    >
                @else
                    <input
                        id="dept-max-price"
                        type="number"
                        name="max_price"
                        min="1"
                        step="500"
                        value="{{ $activeMaxPrice !== null ? (int) round($activeMaxPrice) : '' }}"
                        placeholder="e.g. {{ $budgetPresets[0]['limit'] ?? 50000 }}"
                        class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                    >
                @endif
            </div>

            {{-- Brand Filter --}}
            <div>
                <label for="dept-brand" class="block text-xs font-medium text-slate-500 mb-1">Brand</label>
                <select
                    id="dept-brand"
                    name="brand"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">All Brands</option>
                    @foreach ($brands as $brandName)
                        <option value="{{ $brandName }}" @selected($activeBrand === $brandName)>{{ $brandName }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Store Filter --}}
            <div>
                <label for="dept-store" class="block text-xs font-medium text-slate-500 mb-1">Store</label>
                <select
                    id="dept-store"
                    name="store"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">All Stores</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->slug }}" @selected($activeStore === $store->slug)>{{ $store->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- PTA Status Filter (Mobiles & Tablets only) --}}
            @if ($supportsPta)
                <div>
                    <label for="dept-pta" class="block text-xs font-medium text-slate-500 mb-1">PTA Status</label>
                    <select
                        id="dept-pta"
                        name="pta_status"
                        class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                    >
                        <option value="">All PTA Tiers</option>
                        <option value="pta_approved" @selected($activePtaStatus === 'pta_approved')>PTA Approved</option>
                        <option value="non_pta" @selected($activePtaStatus === 'non_pta')>Non-PTA</option>
                        <option value="jv" @selected($activePtaStatus === 'jv')>JV Locked</option>
                    </select>
                </div>
            @endif

            {{-- Sort Select --}}
            <div>
                <label for="dept-sort" class="block text-xs font-medium text-slate-500 mb-1">Sort By</label>
                <select
                    id="dept-sort"
                    name="sort"
                    class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    <option value="stores_desc" @selected($sort === 'stores_desc')>Most Compared</option>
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

        {{-- Department Budget Presets & Multi-Store Toggle --}}
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-xs font-medium text-slate-500 mr-1">Quick budget:</span>
                @foreach ($budgetPresets as $preset)
                    <a
                        href="{{ $preset['url'] }}"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium border transition {{ $activeMaxPrice !== null && (int) round($activeMaxPrice) === $preset['limit'] ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-300 hover:text-emerald-700' }}"
                    >
                        {{ $preset['label'] }}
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

    @if (!empty($sponsoredProducts) && $sponsoredProducts->isNotEmpty())
        <section aria-label="Sponsored Department Picks" class="mb-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-800">Sponsored Picks</h2>
                <span class="text-[11px] text-slate-400">Promoted in {{ $departmentLabel }}</span>
            </div>
            <div class="space-y-4">
                @foreach ($sponsoredProducts as $sponsoredProduct)
                    <x-product-card :product="$sponsoredProduct" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($products->total() > 0)
        {{-- Results Count & Sort Pills --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <p class="text-sm text-slate-600">
                Showing <span class="font-semibold text-slate-900">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                in {{ $departmentLabel }}
            </p>

            <div class="inline-flex flex-wrap items-center rounded-xl bg-white border border-slate-200 p-1 self-start sm:self-auto" role="group" aria-label="Sort by">
                <a
                    href="{{ $sortUrls['price_asc'] }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'price_asc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Price: Low to High
                </a>
                <a
                    href="{{ $sortUrls['price_desc'] }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'price_desc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Price: High to Low
                </a>
                <a
                    href="{{ $sortUrls['stores_desc'] }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'stores_desc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Most Compared
                </a>
            </div>
        </div>

        <div class="space-y-5">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <x-ad-slot slot="department-mid" />

        @if ($products->hasPages())
            <div class="mt-8">
                {{ $products->links() }}
            </div>
        @endif
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
            <h2 class="text-xl font-bold text-slate-900">No {{ strtolower($departmentLabel) }} matched those filters</h2>
            <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">
                Try clearing a filter or broadening your PKR budget to explore all offers in {{ $departmentLabel }}.
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ $resetUrl }}" class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">
                    View all {{ $departmentLabel }}
                </a>
                <a href="{{ route('home') }}" class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold transition">
                    Back to Home
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
