@extends('layouts.admin')

@section('title', 'Stores & Scraper Health')
@section('heading', 'Stores, Proxy Routing & Commercial Rate Cards')

@section('content')
@php
    $canManageStores = auth()->user()->hasPermission('stores.manage');
    $testResult = session('store_test_result');
@endphp

@if (is_array($testResult))
    <section class="rounded-2xl border {{ ($testResult['status_code'] ?? 0) >= 200 && ($testResult['status_code'] ?? 0) < 300 ? 'border-emerald-200 bg-emerald-50/70' : 'border-rose-200 bg-rose-50/70' }} p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">
                    Dry-Run URL Probe Result — {{ $testResult['store_name'] }}
                </h2>
                <p class="text-xs text-slate-600 break-all mt-0.5">{{ $testResult['url'] }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-800 tabular-nums">
                    HTTP {{ $testResult['status_code'] }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 tabular-nums">
                    {{ $testResult['duration_ms'] }}ms · {{ $testResult['strategy'] }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white tabular-nums">
                    {{ $testResult['items_found'] }} items parsed
                </span>
            </div>
        </div>

        @if (!empty($testResult['page_title']))
            <p class="text-xs text-slate-700"><strong>Page Title:</strong> {{ $testResult['page_title'] }}</p>
        @endif

        @if (!empty($testResult['error']))
            <p class="text-xs text-rose-700 font-medium"><strong>Error:</strong> {{ $testResult['error'] }}</p>
        @endif

        @if (!empty($testResult['sample_items']))
            <div class="bg-white rounded-xl border border-slate-200/80 divide-y divide-slate-100 text-xs">
                @foreach ($testResult['sample_items'] as $sample)
                    <div class="px-3.5 py-2 flex items-center justify-between gap-3">
                        <span class="font-medium text-slate-800 truncate">{{ $sample['raw_title'] }}</span>
                        <span class="font-bold text-emerald-700 tabular-nums shrink-0">
                            {{ number_format((float) ($sample['original_price'] ?? 0), 2) }} {{ $sample['currency'] ?? '' }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endif

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">All {{ $stores->count() }} Connected Stores</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Monitor scraper SLA (`partial` keeps healthy categories), toggle proxy fallback (`SCRAPER_PROXY_URL`: {{ $proxyConfigured ? 'Configured' : 'Not set' }}), run live URL tests, and manage B2B CPC rates.
            </p>
        </div>

        @if ($canManageStores)
            <form method="POST" action="{{ route('admin.stores.trigger-scrape') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $githubConfigured ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200' }}"
                >
                    Trigger Cloud Scrape
                </button>
            </form>
        @endif
    </div>

    <div class="divide-y divide-slate-200">
        @foreach ($stores as $store)
            @php
                $lastLog = $store->latestScrapeLog;
                $lastProblemLog = $store->latestProblemScrapeLog ?? $store->latestFailedScrapeLog;
                $lastScrapedAt = $lastLog?->finished_at ?? $lastLog?->started_at;
                if (! $lastScrapedAt && $store->last_listing_scraped_at) {
                    $lastScrapedAt = \Illuminate\Support\Carbon::parse($store->last_listing_scraped_at);
                }
                $statusClasses = match ($lastLog?->status) {
                    'success' => 'bg-emerald-100 text-emerald-800',
                    'partial' => 'bg-amber-100 text-amber-900 border border-amber-200',
                    default => 'bg-rose-100 text-rose-800',
                };
            @endphp
            <div class="p-5 space-y-4 hover:bg-slate-50/40">
                {{-- Top Store Health Summary --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <div class="lg:col-span-3 space-y-1.5 min-w-0">
                        <x-store-badge :store="$store" size="sm" :show-currency="true" :no-truncate="true" name-class="font-bold text-slate-900" />
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            @if (isset($storeScores[$store->id]))
                                @php $stScore = $storeScores[$store->id]; @endphp
                                <span
                                    title="{{ $stScore['tooltip'] }}"
                                    class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-semibold border border-amber-200 cursor-help tabular-nums"
                                >
                                    ★ {{ $stScore['label'] }}/5.0
                                </span>
                            @endif
                            @if ($store->is_verified_partner)
                                <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800 font-semibold border border-sky-200">Verified Partner</span>
                            @endif
                            @if ($store->use_proxy)
                                <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-semibold border border-purple-200">Proxy Enabled</span>
                            @endif
                            @if ((float) $store->cpc_rate_pkr > 0)
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 font-semibold border border-emerald-200 tabular-nums">
                                    Rs. {{ number_format((float) $store->cpc_rate_pkr, 2) }}/click
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="lg:col-span-2 text-xs space-y-1">
                        <div class="text-slate-500">Listings (Active / Inactive)</div>
                        <div class="tabular-nums">
                            <span class="font-bold text-emerald-700">{{ number_format((int) $store->active_listings_count) }}</span>
                            <span class="text-slate-400 mx-0.5">/</span>
                            <span class="text-slate-500">{{ number_format((int) $store->inactive_listings_count) }}</span>
                            <span class="text-slate-400 ml-2">({{ number_format((int) ($store->total_clicks ?? 0)) }} clicks)</span>
                        </div>
                    </div>

                    <div class="lg:col-span-2 text-xs space-y-1">
                        <div class="text-slate-500">Latest Scrape</div>
                        <div class="font-medium text-slate-800">
                            {{ $lastScrapedAt ? $lastScrapedAt->diffForHumans() : 'Never' }}
                        </div>
                        @if ($lastLog)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $statusClasses }}">
                                {{ $lastLog->status }} ({{ $lastLog->items_found }} found)
                            </span>
                        @endif
                    </div>

                    <div class="lg:col-span-4 text-xs">
                        @if ($lastProblemLog && $lastProblemLog->error_details)
                            <div class="rounded-lg border {{ $lastProblemLog->status === 'partial' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-rose-200 bg-rose-50 text-rose-800' }} px-3 py-2 break-words">
                                <div class="text-[10px] font-semibold uppercase tracking-wide mb-0.5">
                                    {{ ucfirst($lastProblemLog->status) }} {{ $lastProblemLog->started_at?->diffForHumans() }}
                                </div>
                                {{ $lastProblemLog->error_details }}
                            </div>
                        @else
                            <span class="text-slate-400">No recent warnings or failures</span>
                        @endif
                    </div>

                    <div class="lg:col-span-1 flex lg:justify-end">
                        @if ($canManageStores)
                            <form method="POST" action="{{ route('admin.stores.toggle', $store) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold border transition cursor-pointer {{ $store->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
                                >
                                    {{ $store->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($canManageStores)
                    {{-- Affiliate Template & Dry-Run URL Tester --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                        <form method="POST" action="{{ route('admin.stores.affiliate', $store) }}" class="flex items-center gap-2">
                            @csrf
                            <input
                                type="text"
                                name="affiliate_url_template"
                                value="{{ $store->affiliate_url_template }}"
                                placeholder="Affiliate template: https://partner.example/go?url={encoded_url}"
                                class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                            >
                            <button type="submit" class="min-h-[34px] px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer shrink-0">
                                Save Affiliate
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.stores.test-url', $store) }}" class="flex items-center gap-2">
                            @csrf
                            <input
                                type="url"
                                name="test_url"
                                value="{{ rtrim((string) $store->base_url, '/') }}"
                                required
                                placeholder="Category or product URL to dry-run test..."
                                class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                            >
                            <button type="submit" class="min-h-[34px] px-3 py-1 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold cursor-pointer shrink-0">
                                Dry-Run Test URL
                            </button>
                        </form>
                    </div>

                    {{-- B2B Commercial Rate Card, Proxy Toggle & Trust Chips --}}
                    <form method="POST" action="{{ route('admin.stores.commercial', $store) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end bg-slate-50/80 rounded-xl border border-slate-200/70 p-3 text-xs">
                        @csrf
                        <div class="lg:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">CPC Rate (PKR)</label>
                            <input
                                type="number"
                                name="cpc_rate_pkr"
                                step="0.01"
                                min="0"
                                value="{{ number_format((float) $store->cpc_rate_pkr, 2, '.', '') }}"
                                class="w-full min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-900 tabular-nums"
                            >
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Partner Email</label>
                            <input
                                type="email"
                                name="partner_contact_email"
                                value="{{ $store->partner_contact_email }}"
                                placeholder="billing@store.pk"
                                class="w-full min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-900"
                            >
                        </div>

                        <div class="lg:col-span-3">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Shipping Chip</label>
                            <input
                                type="text"
                                name="shipping_summary"
                                value="{{ $store->shipping_summary }}"
                                placeholder="Nationwide COD • 2-4 days"
                                class="w-full min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-900"
                            >
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Warranty Chip</label>
                            <input
                                type="text"
                                name="warranty_summary"
                                value="{{ $store->warranty_summary }}"
                                placeholder="Official Brand Warranty"
                                class="w-full min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-900"
                            >
                        </div>

                        <div class="lg:col-span-2 flex flex-col gap-1.5 pb-0.5">
                            <label class="inline-flex items-center gap-1.5 font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_verified_partner" value="1" @checked($store->is_verified_partner) class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600">
                                <span>Verified Partner</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="use_proxy" value="1" @checked($store->use_proxy) class="w-3.5 h-3.5 rounded border-slate-300 text-purple-600">
                                <span>Use Proxy</span>
                            </label>
                        </div>

                        <div class="lg:col-span-1 flex lg:justify-end">
                            <button type="submit" class="w-full lg:w-auto h-9 px-3.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold whitespace-nowrap shrink-0 cursor-pointer">
                                Update
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</section>
@endsection
