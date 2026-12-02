@extends('layouts.partner')

@section('title', 'Partner Overview')
@section('heading', 'Merchant Partner Overview — ' . $store->name)

@section('content')

{{-- Store-Scoped KPI Cards --}}
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active / Inactive SKUs</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">
            <span class="text-emerald-700">{{ number_format($activeListings) }}</span>
            <span class="text-slate-400 text-base font-normal">/ {{ number_format($inactiveListings) }}</span>
        </div>
        <div class="mt-1 text-xs text-slate-500">
            @if ($latestScrape)
                Last scrape {{ $latestScrape->finished_at?->diffForHumans() ?? $latestScrape->started_at?->diffForHumans() }} ({{ $latestScrape->status }})
            @else
                Pending initial scrape
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">7d / 30d Billable Clicks</div>
        <div class="mt-1 text-2xl font-bold text-teal-700 tabular-nums">
            {{ number_format($clicks7d) }}
            <span class="text-slate-400 text-base font-normal">/ {{ number_format($clicks30d) }}</span>
        </div>
        <div class="mt-1 text-xs text-amber-700">
            {{ number_format($filtered30d) }} bot / duplicate clicks filtered (Rs. 0 billed)
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Configured CPC Rate</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">
            Rs. {{ number_format($cpcRate, 2) }}
        </div>
        <div class="mt-1 text-xs text-slate-500">
            Est. 30d total: <strong class="text-slate-800">Rs. {{ number_format($estimated30dPkr, 2) }}</strong>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-teal-200 bg-teal-50/40 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-teal-800">Competitiveness Win Rate</div>
        <div class="mt-1 text-2xl font-bold text-teal-900 tabular-nums">{{ $benchmark['win_rate_pct'] }}%</div>
        <div class="mt-1 text-xs text-teal-800">
            Lowest price on <strong>{{ number_format($benchmark['win_count']) }}</strong> of <strong>{{ number_format($benchmark['competed_products']) }}</strong> matched multi-store SKUs
        </div>
    </div>
</section>

{{-- Algorithmic Store Reliability Score --}}
@if (isset($reliabilityScore))
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Algorithmic Store Reliability Score</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-amber-600 tabular-nums">★ {{ $reliabilityScore['label'] }}</span>
                <span class="text-xs text-slate-500">/ 5.0</span>
                <span class="text-xs text-slate-500">· Displayed on public product comparison rows</span>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                <div class="text-[11px] text-slate-500">Scraper Uptime (35%)</div>
                <div class="font-bold text-slate-900 tabular-nums">{{ number_format($reliabilityScore['breakdown']['uptime_pct'], 0) }}%</div>
            </div>
            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                <div class="text-[11px] text-slate-500">Price Accuracy (30%)</div>
                <div class="font-bold text-slate-900 tabular-nums">{{ number_format($reliabilityScore['breakdown']['accuracy_pct'], 0) }}%</div>
            </div>
            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                <div class="text-[11px] text-slate-500">Freshness (20%)</div>
                <div class="font-bold text-slate-900 tabular-nums">{{ number_format($reliabilityScore['breakdown']['freshness_pct'], 0) }}%</div>
            </div>
            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                <div class="text-[11px] text-slate-500">Partner Trust (15%)</div>
                <div class="font-bold text-slate-900 tabular-nums">{{ number_format($reliabilityScore['breakdown']['trust_pct'], 0) }}%</div>
            </div>
        </div>
    </section>
@endif

{{-- Anonymized Benchmark & Quick Actions --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
        <h2 class="text-base font-bold text-slate-900">Anonymized Category Price Benchmark</h2>
        <p class="text-xs text-slate-500">
            Measures how often {{ $store->name }} holds the lowest verified PKR offer compared anonymously against rival competing stores.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                <div class="text-slate-500">Multi-Store Overlap</div>
                <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($benchmark['competed_products']) }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                <div class="text-slate-500">Avg Gap vs Cheapest</div>
                <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">
                    +Rs. {{ number_format($benchmark['avg_delta_pkr'], 0) }}
                    <span class="text-xs font-normal text-slate-500">(+{{ $benchmark['avg_delta_pct'] }}%)</span>
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                <div class="text-slate-500">Top Winning Category</div>
                <div class="mt-0.5 text-base font-bold text-indigo-700 truncate">{{ $benchmark['top_department_label'] }}</div>
            </div>
        </div>
    </section>

    <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
        <h2 class="text-base font-bold text-slate-900">Quick Partner Actions</h2>
        <div class="flex flex-col gap-2 text-xs">
            <a href="{{ route('partner.statement', ['range' => '30d', 'format' => 'html']) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-center transition">
                View 30d Printable Billing Statement ↗
            </a>
            <a href="{{ route('partner.statement', ['range' => '30d', 'format' => 'csv']) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-800 font-semibold text-center transition">
                Download 30d CSV Statement
            </a>
            <a href="{{ route('partner.profile') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-center transition">
                Edit Storefront Shipping &amp; Warranty Chips
            </a>
        </div>
    </section>
</div>
@endsection
