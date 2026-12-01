@extends('layouts.app')

@section('title', 'Founder Ops Dashboard | PriceScout')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex-1 space-y-8">
    {{-- Ops Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-900 text-white mb-2">
                Internal Ops · Protected
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                Founder Ops Dashboard
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Catalog health, per-store scraper freshness, affiliate templates, and outbound referral clicks.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <form method="POST" action="{{ route('ops.cache.clear') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer"
                >
                    Clear Navigation &amp; Homepage Cache
                </button>
            </form>
        </div>
    </div>

    {{-- Flash Messages & Validation Errors --}}
    @if (session('ops_status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('ops_status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- KPI Summary Cards --}}
    <section aria-label="KPI summary" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Active Products</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">
                {{ number_format($kpis['active_products']) }}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Active Listings</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">
                {{ number_format($kpis['active_listings']) }}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Multi-Store Matches</div>
            <div class="mt-1 text-2xl font-bold text-indigo-700 tabular-nums">
                {{ number_format($kpis['multi_store_matches']) }}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Total Outbound Clicks</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">
                {{ number_format($kpis['total_outbound_clicks']) }}
            </div>
        </div>

        <div class="col-span-2 sm:col-span-1 bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Active Price Drops</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">
                {{ number_format($kpis['active_price_drops']) }}
            </div>
        </div>
    </section>

    {{-- Store Health & Clicks Table --}}
    <section aria-labelledby="ops-stores-heading" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <div>
                <h2 id="ops-stores-heading" class="text-lg font-bold text-slate-900">
                    Store Health, Clicks &amp; Affiliate Templates
                </h2>
                <p class="text-xs text-slate-500">
                    Supports <code class="px-1 py-0.5 rounded bg-slate-100 text-slate-700">{encoded_url}</code> and <code class="px-1 py-0.5 rounded bg-slate-100 text-slate-700">{url}</code> placeholders.
                </p>
            </div>
            <span class="text-xs font-semibold text-slate-500 tabular-nums">{{ $stores->count() }} stores</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Store</th>
                        <th class="px-4 py-3">Active / Inactive</th>
                        <th class="px-4 py-3">Last Scraped</th>
                        <th class="px-4 py-3 text-right">Clicks</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 min-w-[320px]">Affiliate URL Template</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($stores as $store)
                        @php
                            $lastLog = $store->latestScrapeLog;
                            $lastScrapedAt = $lastLog?->finished_at ?? $lastLog?->started_at;
                            if (! $lastScrapedAt && $store->last_listing_scraped_at) {
                                $lastScrapedAt = \Illuminate\Support\Carbon::parse($store->last_listing_scraped_at);
                            }
                            $logStatus = $lastLog?->status;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition align-middle">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-store-badge :store="$store" size="sm" :show-currency="true" name-class="font-semibold text-slate-900" />
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-xs">
                                <span class="font-semibold text-emerald-700">{{ number_format((int) $store->active_listings_count) }}</span>
                                <span class="text-slate-400 mx-0.5">/</span>
                                <span class="text-slate-500">{{ number_format((int) $store->inactive_listings_count) }}</span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                @if ($lastScrapedAt)
                                    <div title="{{ $lastScrapedAt->toIso8601String() }}">
                                        {{ $lastScrapedAt->diffForHumans() }}
                                    </div>
                                @else
                                    <span class="text-slate-400">Never</span>
                                @endif
                                @if ($logStatus)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold mt-0.5 {{ $logStatus === 'success' ? 'bg-emerald-100 text-emerald-800' : ($logStatus === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                        {{ $logStatus }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-slate-900">
                                {{ number_format((int) ($store->total_clicks ?? 0)) }}
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <form method="POST" action="{{ route('ops.stores.toggle', $store) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border transition cursor-pointer {{ $store->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
                                    >
                                        {{ $store->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>

                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('ops.stores.affiliate', $store) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input
                                        type="text"
                                        name="affiliate_url_template"
                                        value="{{ $store->affiliate_url_template }}"
                                        placeholder="https://partner.example/track?url={encoded_url}"
                                        aria-label="Affiliate URL template for {{ $store->name }}"
                                        class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                                    >
                                    <button
                                        type="submit"
                                        class="min-h-[34px] px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer shrink-0"
                                    >
                                        Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Top 15 Clicked Products Table --}}
    <section aria-labelledby="ops-clicks-heading" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <h2 id="ops-clicks-heading" class="text-lg font-bold text-slate-900">
                Top 15 Clicked Products
            </h2>
            <span class="text-xs font-semibold text-slate-500 tabular-nums">{{ $topClickedListings->count() }} offers</span>
        </div>

        @if ($topClickedListings->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Product</th>
                            <th class="px-4 py-3">Store</th>
                            <th class="px-4 py-3 text-right">Price (PKR)</th>
                            <th class="px-4 py-3 text-right">Clicks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($topClickedListings as $idx => $listing)
                            @php
                                $productTitle = $listing->product ? $listing->product->displayTitle() : $listing->raw_title;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3 text-xs font-semibold text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900 max-w-md truncate">
                                    @if ($listing->product?->slug)
                                        <a href="{{ route('product.show', $listing->product->slug) }}" class="hover:text-indigo-700 transition">
                                            {{ $productTitle }}
                                        </a>
                                    @else
                                        {{ $productTitle }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-store-badge :store="$listing->store" size="sm" name-class="text-xs font-semibold text-slate-800" />
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold text-emerald-700 tabular-nums">
                                    {{ $listing->formattedNormalizedPricePkr() }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-bold text-slate-900 tabular-nums">
                                    {{ number_format((int) $listing->outbound_clicks) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-6 text-center text-sm text-slate-500">
                No outbound store clicks recorded yet.
            </div>
        @endif
    </section>
</div>
@endsection
