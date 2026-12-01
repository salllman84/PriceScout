@extends('layouts.admin')

@section('title', 'Overview')
@section('heading', 'Operations Overview')

@section('content')
@php
    $canMarketing = auth()->user()->hasRole('super_admin', 'marketer');
@endphp

{{-- KPI Grid --}}
<section aria-label="Key metrics" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Active Products</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($kpis['active_products']) }}</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['multi_store_matches']) }} multi-store matches</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Active Store Listings</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($kpis['active_listings']) }}</div>
        <div class="mt-1 text-[11px] text-emerald-700 font-medium">{{ number_format($kpis['active_price_drops']) }} active price drops</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Outbound Clicks (7d / 30d)</div>
        <div class="mt-1 text-2xl font-bold text-indigo-700 tabular-nums">
            {{ number_format($kpis['clicks_7d']) }}
            <span class="text-sm font-semibold text-slate-400">/ {{ number_format($kpis['clicks_30d']) }}</span>
        </div>
        <div class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['total_clicks']) }} all-time total</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Open Price Reports</div>
        <div class="mt-1 text-2xl font-bold {{ $kpis['open_reports'] > 0 ? 'text-rose-600' : 'text-emerald-700' }} tabular-nums">
            {{ number_format($kpis['open_reports']) }}
        </div>
        <div class="mt-1 text-[11px]">
            <a href="{{ route('admin.reports.index') }}" class="font-semibold text-indigo-600 hover:underline">Review queue →</a>
        </div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- 7-Day Click Trend --}}
    <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">7-Day Outbound Click Trend</h2>
                <p class="text-xs text-slate-500">
                    Prior 7 days: {{ number_format($kpis['clicks_prior_7d']) }} · Last 30 days: {{ number_format($kpis['clicks_30d']) }}
                </p>
            </div>
            @if ($canMarketing)
                <a href="{{ route('admin.analytics.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                    Full report →
                </a>
            @endif
        </div>

        <div class="space-y-2.5">
            @foreach ($dailyRows as $row)
                @php
                    $widthPct = $maxDailyClicks > 0 ? round(($row['clicks'] / $maxDailyClicks) * 100) : 0;
                @endphp
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-12 text-slate-500 font-medium shrink-0">{{ $row['date'] }}</span>
                    <div class="flex-1 h-5 rounded-lg bg-slate-100 overflow-hidden">
                        <div class="h-full bg-indigo-500 rounded-lg" style="width: {{ max(2, $widthPct) }}%"></div>
                    </div>
                    <span class="w-10 text-right font-semibold text-slate-800 tabular-nums shrink-0">{{ number_format($row['clicks']) }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Recent Scraper Failure Alerts --}}
    <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Recent Scraper Alerts</h2>
            @if ($canMarketing)
                <a href="{{ route('admin.stores.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                    All 12 stores →
                </a>
            @endif
        </div>

        @if ($scraperAlerts->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($scraperAlerts as $alert)
                    <div class="py-3 first:pt-0 last:pb-0 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-slate-900">{{ $alert->store?->name ?? 'Store #'.$alert->store_id }}</span>
                            <span class="text-xs text-slate-400">{{ $alert->started_at?->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5 break-words">
                            {{ $alert->error_details ?: 'Scrape failed without error message.' }}
                        </p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800">
                No failed scrape runs logged.
            </div>
        @endif
    </section>
</div>

{{-- Unread / Open Price Reports --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-base font-bold text-slate-900">Unread Shopper Price Reports</h2>
        <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Manage queue →
        </a>
    </div>

    @if ($openReports->isNotEmpty())
        <div class="divide-y divide-slate-100">
            @foreach ($openReports as $report)
                <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-100 text-rose-800">
                                {{ $report->issueLabel() }}
                            </span>
                            <span class="text-sm font-semibold text-slate-900 truncate">
                                {{ $report->product?->displayTitle() ?? 'Product #'.$report->product_id }}
                            </span>
                            @if ($report->listing?->store)
                                <span class="text-xs text-slate-500">({{ $report->listing->store->name }})</span>
                            @endif
                        </div>
                        @if ($report->details)
                            <p class="mt-1 text-xs text-slate-600">{{ $report->details }}</p>
                        @endif
                    </div>
                    <span class="text-xs text-slate-400 shrink-0">{{ $report->created_at?->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-6 text-center text-sm text-slate-500">
            No open price reports right now.
        </div>
    @endif
</section>
@endsection
