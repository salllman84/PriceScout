@extends('layouts.app')

@php
    $displayTitle = $product->displayTitle();
    $ptaLabel = $product->ptaLabel();
    $priceDrop = $product->priceDropAmount();
    $productMetaDesc = "Compare {$displayTitle}".($product->variant_key ? " ({$product->variant_key})" : '')." prices across {$storeCount} ".($storeCount === 1 ? 'store' : 'stores')." starting from ".($cheapest ? $cheapest->formattedNormalizedPricePkr() : 'best available PKR price').".";
@endphp

@section('title', $displayTitle.' — Compare Prices | PriceScout')
@section('canonical_url', route('product.show', $product->slug))
@section('meta_description', $productMetaDesc)
@section('og_type', 'product')
@if ($imageUrl)
    @section('og_image', $imageUrl)
@endif

@push('head')
<script type="application/ld+json">{!! $schemaJsonLd !!}</script>
@endpush

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex-1 space-y-8">
    {{-- Breadcrumb --}}
    <nav class="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>

        @if ($departmentSlug && $departmentLabel)
            <span aria-hidden="true">/</span>
            <a href="{{ route('department.show', ['department' => $departmentSlug]) }}" class="hover:text-indigo-600 transition">
                {{ $departmentLabel }}
            </a>
        @endif

        @if ($product->category && $categoryLabel && $product->category !== $departmentSlug)
            <span aria-hidden="true">/</span>
            <a
                href="{{ $departmentSlug ? route('department.show', ['department' => $departmentSlug, 'category' => $product->category]) : route('search', ['category' => $product->category]) }}"
                class="hover:text-indigo-600 transition"
            >
                {{ $categoryLabel }}
            </a>
        @endif

        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900 truncate max-w-xs sm:max-w-md">{{ $displayTitle }}</span>
    </nav>

    @if (session('report_submitted'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('report_submitted') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Product Hero Overview --}}
    <section class="bg-white rounded-3xl border border-slate-200 shadow-xs p-5 sm:p-8">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-center">
            <div class="md:col-span-4 h-60 sm:h-72 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-center p-4 overflow-hidden">
                @if ($imageUrl)
                    <img
                        src="{{ $imageUrl }}"
                        alt="{{ $displayTitle }}"
                        class="max-h-full max-w-full object-contain"
                        onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                    >
                @endif
                <div class="{{ $imageUrl ? 'hidden' : '' }} text-slate-300" aria-hidden="true">
                    <x-category-icon :category="$product->category" class="w-16 h-16" />
                </div>
            </div>

            <div class="md:col-span-8 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($product->brand)
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800">
                            {{ $product->brand }}
                        </span>
                    @endif

                    @if ($product->model_number)
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700">
                            Model: {{ $product->model_number }}
                        </span>
                    @endif

                    @if ($product->variant_key)
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-slate-900 text-white">
                            {{ $product->variant_key }}
                        </span>
                    @endif

                    @if ($ptaLabel)
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold {{ $product->ptaBadgeClasses() }}">
                            {{ $ptaLabel }}
                        </span>
                    @endif

                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold {{ $storeCount >= 2 ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700' }}">
                        Available at {{ $storeCount }} {{ \Illuminate\Support\Str::plural('store', $storeCount) }}
                    </span>

                    @if ($product->isCurrentlySponsored())
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                            Sponsored
                        </span>
                    @endif

                    @if (!empty($priceIntel['is_all_time_low']))
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-teal-600 text-white">
                            All-Time Low
                        </span>
                    @endif

                    @if (!empty($priceIntel['is_inflated_discount']))
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200" title="Recent price drop still sits near or above the 30-day median price">
                            Recent Price Spike Detected
                        </span>
                    @endif

                    @if (($priceDrop >= 1 || ($storeCount >= 2 && $savings > 0)) && isset($priceIntel['deal_quality_score']))
                        @php
                            $pScore = (int) $priceIntel['deal_quality_score'];
                            $pScoreClass = $pScore >= 75
                                ? 'bg-emerald-600 text-white'
                                : ($pScore >= 50
                                    ? 'bg-indigo-100 text-indigo-800 border border-indigo-200'
                                    : 'bg-slate-100 text-slate-700');
                        @endphp
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold tabular-nums {{ $pScoreClass }}">
                            Deal Score: {{ $pScore }}/100
                        </span>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 leading-tight break-words">
                        {{ $displayTitle }}
                    </h1>
                    <button
                        type="button"
                        data-compare-toggle
                        data-compare-slug="{{ $product->slug }}"
                        data-compare-title="{{ $displayTitle }}"
                        data-compare-image="{{ $product->image_url ?: ($cheapest?->image_url ?? '') }}"
                        aria-pressed="false"
                        class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition cursor-pointer shrink-0 self-start"
                    >
                        + Compare
                    </button>
                </div>

                @if ($cheapest)
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-3.5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">
                                Lowest Price
                            </div>
                            <div class="text-2xl sm:text-3xl font-bold text-emerald-800 tabular-nums mt-0.5">
                                {{ $cheapest->formattedNormalizedPricePkr() }}
                            </div>
                            <div class="text-xs text-emerald-700 mt-0.5">
                                at <span class="font-semibold">{{ $cheapest->store->name }}</span>
                                @if ($cheapest->currency !== 'PKR')
                                    ({{ $cheapest->formattedOriginalPrice() }} {{ $cheapest->currency }})
                                @endif
                            </div>
                            @if ($priceDrop >= 1)
                                <div class="mt-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200 tabular-nums">
                                    ↓ Dropped Rs. {{ number_format($priceDrop, 0) }}
                                    @if ($product->previous_min_price_pkr)
                                        <span class="ml-1 font-normal text-emerald-700">(was Rs. {{ number_format($product->previous_min_price_pkr, 0) }})</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if ($storeCount >= 2 && $savings > 0)
                            <div class="rounded-2xl bg-indigo-50 border border-indigo-200 px-5 py-3.5">
                                <div class="text-xs font-semibold uppercase tracking-wide text-indigo-700">
                                    Potential Savings
                                </div>
                                <div class="text-xl sm:text-2xl font-bold text-indigo-900 tabular-nums mt-0.5">
                                    Save Rs. {{ number_format($savings, 0) }}
                                </div>
                                <div class="text-xs text-indigo-700 mt-0.5">
                                    {{ $savingsPercent }}% cheaper than highest listing (Rs. {{ number_format($maxPrice, 0) }})
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Zero-Account Target Price Drop Alert --}}
                    <div class="pt-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-xs font-bold uppercase tracking-wide text-slate-700">
                                    Notify Me on Price Drop
                                </div>
                                <span class="text-[11px] text-slate-500">No account needed · One-click unsubscribe</span>
                            </div>

                            @if (session('alert_status'))
                                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs text-emerald-800 font-medium">
                                    {{ session('alert_status') }}
                                </div>
                            @endif

                            @if ($errors->has('email') || $errors->has('target_price_pkr'))
                                <div class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">
                                    {{ $errors->first('email') ?: $errors->first('target_price_pkr') }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('product.alert', $product->slug) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                @csrf
                                <label class="sr-only" for="alert-email-{{ $product->id }}">Email address</label>
                                <input
                                    id="alert-email-{{ $product->id }}"
                                    type="email"
                                    name="email"
                                    required
                                    value="{{ old('email') }}"
                                    placeholder="you@example.com"
                                    class="flex-1 min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none"
                                >
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-semibold text-slate-500">≤ Rs.</span>
                                    <label class="sr-only" for="alert-target-{{ $product->id }}">Target price in PKR</label>
                                    <input
                                        id="alert-target-{{ $product->id }}"
                                        type="number"
                                        name="target_price_pkr"
                                        required
                                        min="100"
                                        max="50000000"
                                        value="{{ old('target_price_pkr', (int) max(100, round($minPrice * 0.95))) }}"
                                        class="w-28 rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs sm:text-sm text-slate-900 tabular-nums focus:border-indigo-500 focus:outline-none"
                                    >
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold transition cursor-pointer shrink-0">
                                    Notify Me
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Store-by-Store Price Comparison Table --}}
    <section aria-labelledby="offers-heading" class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 sm:px-8 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 id="offers-heading" class="text-lg sm:text-xl font-bold text-slate-900">
                    Compare Store Prices
                </h2>
                <p class="text-xs sm:text-sm text-slate-500">
                    Sorted lowest to highest in PKR. Click Visit Store / Buy to open the seller's page directly.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-slate-500 tabular-nums">
                    {{ $listings->count() }} {{ \Illuminate\Support\Str::plural('offer', $listings->count()) }}
                </span>
                <button
                    type="button"
                    data-report-open
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:text-rose-700 hover:border-rose-200 hover:bg-rose-50/60 transition cursor-pointer"
                >
                    Report wrong price
                </button>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($listings as $listing)
                @php
                    $isLowest = (bool) ($listing->lowest_price ?? false);
                @endphp
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 px-5 sm:px-8 py-4 {{ $isLowest ? 'bg-emerald-50/60' : 'bg-white hover:bg-slate-50/70' }} transition">
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-store-badge :store="$listing->store" size="md" name-class="text-base font-bold text-slate-900" />

                            @if ($listing->store?->is_verified_partner)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-800 border border-sky-200">
                                    Verified Partner
                                </span>
                            @endif

                            @if (isset($storeScores[$listing->store_id]))
                                @php $stScore = $storeScores[$listing->store_id]; @endphp
                                <span
                                    title="{{ $stScore['tooltip'] }}"
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 cursor-help tabular-nums"
                                >
                                    ★ {{ $stScore['label'] }}
                                </span>
                            @endif

                            @if ($listing->currency !== 'PKR')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-600">
                                    {{ $listing->currency }} → PKR
                                </span>
                            @endif

                            @if ($isLowest)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Lowest Price
                                </span>
                            @endif

                            @if ($listing->last_scraped_at)
                                <span class="text-xs text-slate-400">
                                    Updated {{ $listing->last_scraped_at->diffForHumans() }}
                                </span>
                            @endif
                        </div>

                        @if ($listing->store?->shipping_summary || $listing->store?->warranty_summary)
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-600">
                                @if ($listing->store->shipping_summary)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/80">
                                        {{ $listing->store->shipping_summary }}
                                    </span>
                                @endif
                                @if ($listing->store->warranty_summary)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/80">
                                        {{ $listing->store->warranty_summary }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        <p class="text-xs sm:text-sm text-slate-600 break-words">
                            {{ $listing->raw_title }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between md:justify-end gap-5 shrink-0">
                        <div class="text-left md:text-right">
                            <div class="text-lg sm:text-xl font-bold tabular-nums {{ $isLowest ? 'text-emerald-700' : 'text-slate-900' }}">
                                {{ $listing->formattedNormalizedPricePkr() }}
                            </div>

                            @if ($listing->currency !== 'PKR')
                                <div class="text-xs text-slate-500 tabular-nums">
                                    {{ $listing->formattedOriginalPrice() }} {{ $listing->currency }}
                                </div>
                            @endif
                        </div>

                        <a
                            href="{{ route('out', $listing) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-5 py-2.5 rounded-xl text-sm font-semibold transition shrink-0 {{ $isLowest ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}"
                        >
                            <span>Visit Store / Buy</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-4.5-6H21m0 0v7.5m0-7.5L10.5 14.5" />
                            </svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 30d / 90d Price History & All-Time Low Chart --}}
    @php
        $series30 = $priceIntel['series_30d'] ?? [];
        $series90 = $priceIntel['series_90d'] ?? [];
        $allTimeLowPkr = $priceIntel['all_time_low_pkr'] ?? null;
        $median30dPkr = $priceIntel['median_30d_pkr'] ?? null;
    @endphp
    <section
        aria-labelledby="price-history-heading"
        class="bg-white rounded-3xl border border-slate-200 shadow-xs p-5 sm:p-8"
        data-price-history-widget
        data-series-30d='@json($series30)'
        data-series-90d='@json($series90)'
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 id="price-history-heading" class="text-lg sm:text-xl font-bold text-slate-900">
                    Price History &amp; Market Intelligence
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Daily lowest recorded PKR price across verified stores.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    data-chart-range="30d"
                    aria-pressed="true"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 text-white transition cursor-pointer"
                >
                    30 Days
                </button>
                <button
                    type="button"
                    data-chart-range="90d"
                    aria-pressed="false"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                >
                    90 Days
                </button>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Current Best</div>
                <div class="mt-0.5 text-base font-bold text-slate-900 tabular-nums">
                    Rs. {{ number_format((float) ($priceIntel['current_min_pkr'] ?? $minPrice), 0) }}
                </div>
            </div>
            <div class="rounded-xl {{ !empty($priceIntel['is_all_time_low']) ? 'bg-teal-50 border-teal-200' : 'bg-slate-50 border-slate-200' }} border px-4 py-3">
                <div class="text-[11px] font-semibold uppercase tracking-wide {{ !empty($priceIntel['is_all_time_low']) ? 'text-teal-700' : 'text-slate-500' }}">
                    All-Time Low
                </div>
                <div class="mt-0.5 text-base font-bold {{ !empty($priceIntel['is_all_time_low']) ? 'text-teal-900' : 'text-slate-900' }} tabular-nums">
                    {{ $allTimeLowPkr !== null ? 'Rs. ' . number_format((float) $allTimeLowPkr, 0) : 'Tracking' }}
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">30-Day Median</div>
                <div class="mt-0.5 text-base font-bold text-slate-900 tabular-nums">
                    {{ $median30dPkr !== null ? 'Rs. ' . number_format((float) $median30dPkr, 0) : 'Building baseline' }}
                </div>
            </div>
        </div>

        @if (!empty($priceIntel['is_inflated_discount']))
            <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs sm:text-sm text-amber-900">
                <strong>Heads up:</strong> The advertised price drop still sits near or above the 30-day typical median (Rs. {{ number_format((float) $median30dPkr, 0) }}), which can happen after short-term pre-sale markups.
            </div>
        @endif

        <div class="mt-5 relative" data-chart-stage>
            <div
                data-chart-tooltip
                class="hidden pointer-events-none absolute z-10 rounded-lg bg-slate-900 text-white px-2.5 py-1.5 text-xs shadow-lg whitespace-nowrap"
            ></div>
            <div data-chart-canvas class="w-full overflow-hidden"></div>
        </div>
    </section>

    <x-ad-slot slot="product-mid" />

    {{-- Related Products --}}
    @if ($relatedProducts->isNotEmpty())
        <section aria-labelledby="related-heading">
            <div class="flex items-center justify-between mb-4">
                <h2 id="related-heading" class="text-lg sm:text-xl font-bold text-slate-900">
                    Related {{ $categoryLabel ?? $departmentLabel ?? 'Products' }}
                </h2>
                @if ($departmentSlug)
                    <a
                        href="{{ $product->category ? route('department.show', ['department' => $departmentSlug, 'category' => $product->category]) : route('department.show', ['department' => $departmentSlug]) }}"
                        class="text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700"
                    >
                        Browse all →
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($relatedProducts as $deal)
                    <x-showcase-card :deal="$deal" />
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- Lightweight Wrong-Price / Broken-Link Report Modal (No Login Required) --}}
<div
    data-report-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="report-modal-title"
    class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="report-modal-title" class="text-lg font-bold text-slate-900">
                    Report a price or link issue
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Help keep PriceScout accurate — no account required.
                </p>
            </div>
            <button
                type="button"
                data-report-close
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer"
            >
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('product.report', $product->slug) }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="report-issue-type" class="block text-xs font-semibold text-slate-700 mb-1">Issue type</label>
                <select
                    id="report-issue-type"
                    name="issue_type"
                    required
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    @foreach (\App\Models\PriceReport::ISSUE_TYPES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="report-listing-id" class="block text-xs font-semibold text-slate-700 mb-1">Store listing (optional)</label>
                <select
                    id="report-listing-id"
                    name="store_listing_id"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    <option value="">General / all listings</option>
                    @foreach ($listings as $offer)
                        <option value="{{ $offer->id }}">
                            {{ $offer->store->name }} — {{ $offer->formattedNormalizedPricePkr() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="report-details" class="block text-xs font-semibold text-slate-700 mb-1">Notes (optional)</label>
                <textarea
                    id="report-details"
                    name="details"
                    rows="3"
                    maxlength="500"
                    placeholder="e.g. Actual price on store site is Rs. 45,000 or product is out of stock."
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button
                    type="button"
                    data-report-close
                    class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Submit Report
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
