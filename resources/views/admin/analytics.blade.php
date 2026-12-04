@extends('layouts.admin')

@section('title', 'Click Analytics')
@section('heading', 'Referral Click Analytics')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="inline-flex items-center rounded-xl bg-white border border-slate-200 p-1 self-start">
        @foreach (['7d' => 'Last 7 Days', '30d' => 'Last 30 Days', 'all' => 'All-Time'] as $key => $label)
            <a
                href="{{ route('admin.analytics.index', ['period' => $key]) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ $period === $key ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="flex items-center gap-3">
        <a
            href="{{ route('admin.analytics.export', ['period' => $period]) }}"
            class="inline-flex items-center px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition"
        >
            Download CSV Report
        </a>
    </div>
</div>

{{-- Traffic Quality & Channel Breakdown --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between min-w-0">
            <div class="text-xs font-medium text-slate-500 whitespace-nowrap">Valid Billable Clicks</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($totalClicks) }}</div>
            <div class="mt-1 text-[11px] text-slate-500 whitespace-nowrap">Attributed clicks ({{ strtoupper($period) }})</div>
        </div>

        <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-xs flex flex-col justify-between min-w-0">
            <div class="text-xs font-medium text-amber-800 whitespace-nowrap">Filtered Bot / Dup</div>
            <div class="mt-1 text-2xl font-bold text-amber-900 tabular-nums">{{ number_format($filteredClicks) }}</div>
            <div class="mt-1 text-[11px] text-amber-700 whitespace-nowrap">Excluded from billing</div>
        </div>
    </div>

    <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3 min-w-0">
        <h2 class="text-sm font-bold text-slate-900">Monetization Channel Breakdown (Billable)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach ($channelBreakdown as $ch)
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 min-w-0">
                    <div class="text-xs font-medium text-slate-500 truncate">{{ $ch['label'] }}</div>
                    <div class="mt-1 flex items-baseline justify-between gap-2">
                        <span class="text-lg font-bold text-slate-900 tabular-nums">{{ number_format($ch['clicks']) }}</span>
                        <span class="text-xs font-semibold text-indigo-600 tabular-nums shrink-0">{{ $ch['share_percent'] }}%</span>
                    </div>
                    <div class="text-[10px] font-mono text-slate-400 mt-0.5 truncate">{{ $ch['channel'] }}</div>
                </div>
            @endforeach
        </div>
    </section>
</div>

{{-- Per-Store Click Breakdown --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-base font-bold text-slate-900">Store Performance Breakdown</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 whitespace-nowrap">Store</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Listings</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Billable</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Filtered</th>
                    <th class="px-4 py-3 w-48 whitespace-nowrap">Billable Share</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">B2B Statement</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @foreach ($storeBreakdown as $row)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <x-store-badge :store="$row['store']" size="sm" :show-currency="true" :no-truncate="true" name-class="font-semibold text-slate-900" />
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600 whitespace-nowrap">{{ number_format($row['active_listings']) }}</td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums text-emerald-700 whitespace-nowrap">{{ number_format($row['clicks']) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-amber-700 whitespace-nowrap">{{ number_format($row['filtered_clicks']) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-3 text-xs min-w-[150px]">
                                <div class="flex-1 h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-indigo-500" style="width: {{ min(100, $row['share_percent']) }}%"></div>
                                </div>
                                <span class="w-12 text-right tabular-nums text-slate-600 shrink-0">{{ $row['share_percent'] }}%</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-xs">
                            <div class="inline-flex items-center gap-1.5">
                                <a
                                    href="{{ route('admin.analytics.statement', ['store' => $row['store'], 'range' => $period, 'format' => 'html']) }}"
                                    target="_blank"
                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold whitespace-nowrap"
                                >
                                    HTML Invoice
                                </a>
                                <a
                                    href="{{ route('admin.analytics.statement', ['store' => $row['store'], 'range' => $period, 'format' => 'csv']) }}"
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold whitespace-nowrap"
                                >
                                    CSV
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Top Clicked Products --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-base font-bold text-slate-900">Top Clicked Products ({{ strtoupper($period) }})</h2>
    </div>

    @if ($topListings !== [])
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">#</th>
                        <th class="px-4 py-3 whitespace-nowrap">Product</th>
                        <th class="px-4 py-3 whitespace-nowrap">Store</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Price</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Billable</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Filtered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($topListings as $idx => $row)
                        @php($listing = $row['listing'])
                        <tr>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-400 tabular-nums whitespace-nowrap">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900 max-w-md truncate">
                                @if ($listing->product?->slug)
                                    <a href="{{ route('product.show', $listing->product->slug) }}" target="_blank" class="hover:text-indigo-700">
                                        {{ $row['title'] }}
                                    </a>
                                @else
                                    {{ $row['title'] }}
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-store-badge :store="$listing->store" size="sm" :no-truncate="true" name-class="text-xs font-semibold text-slate-800" />
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-700 tabular-nums whitespace-nowrap">
                                {{ $listing->formattedNormalizedPricePkr() }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums whitespace-nowrap">
                                {{ number_format($row['clicks']) }}
                            </td>
                            <td class="px-4 py-3 text-right text-amber-700 tabular-nums whitespace-nowrap">
                                {{ number_format($row['filtered_clicks']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-6 text-center text-sm text-slate-500">
            No valid billable referral clicks recorded during this period yet.
        </div>
    @endif
</section>

{{-- Competitor Price-Gap Intelligence Matrix --}}
@if (!empty($competitorMatrix))
    <section id="competitor-matrix" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden space-y-5 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Competitor Price-Gap Intelligence Matrix</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Lowest-Price Wins &amp; competitiveness across {{ number_format($competitorMatrix['multi_store_products']) }} active multi-store matched products (30-min cache).
                </p>
            </div>
        </div>

        {{-- Department Leaders Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach ($competitorMatrix['department_leaders'] as $deptRow)
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-1 min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 truncate">{{ $deptRow['label'] }}</div>
                    @if ($deptRow['leader_store'])
                        <div class="text-sm font-bold text-slate-900 truncate">{{ $deptRow['leader_store']->name }}</div>
                        <div class="text-xs text-emerald-700 font-semibold tabular-nums whitespace-nowrap">
                            {{ number_format($deptRow['win_count']) }} wins ({{ $deptRow['win_rate_pct'] }}%)
                        </div>
                    @else
                        <div class="text-xs text-slate-400">No multi-store overlap</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Store</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Matched SKUs</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Wins</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Win Rate</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Avg Delta</th>
                        <th class="px-4 py-3 whitespace-nowrap">Top Dept</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-xs sm:text-sm">
                    @foreach ($competitorMatrix['store_rows'] as $row)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-store-badge :store="$row['store']" size="sm" :no-truncate="true" name-class="font-semibold text-slate-900" />
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600 whitespace-nowrap">{{ number_format($row['competed_products']) }}</td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-emerald-700 whitespace-nowrap">{{ number_format($row['win_count']) }}</td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-indigo-700 whitespace-nowrap">{{ $row['win_rate_pct'] }}%</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 whitespace-nowrap">
                                +Rs. {{ number_format($row['avg_delta_pkr'], 0) }}
                                <span class="text-slate-400">(+{{ $row['avg_delta_pct'] }}%)</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $row['top_department_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
