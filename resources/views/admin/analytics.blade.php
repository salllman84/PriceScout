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
        <span class="text-xs font-semibold text-slate-600 tabular-nums">
            {{ number_format($totalClicks) }} total referral {{ \Illuminate\Support\Str::plural('click', $totalClicks) }}
        </span>
        <a
            href="{{ route('admin.analytics.export', ['period' => $period]) }}"
            class="inline-flex items-center px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition"
        >
            Download CSV Report
        </a>
    </div>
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
                    <th class="px-4 py-3">Store</th>
                    <th class="px-4 py-3 text-right">Active Listings</th>
                    <th class="px-4 py-3 text-right">Clicks ({{ strtoupper($period) }})</th>
                    <th class="px-4 py-3 w-48">Traffic Share</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @foreach ($storeBreakdown as $row)
                    <tr>
                        <td class="px-4 py-3">
                            <x-store-badge :store="$row['store']" size="sm" :show-currency="true" name-class="font-semibold text-slate-900" />
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ number_format($row['active_listings']) }}</td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums text-slate-900">{{ number_format($row['clicks']) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2 text-xs">
                                <div class="flex-1 h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-indigo-500" style="width: {{ min(100, $row['share_percent']) }}%"></div>
                                </div>
                                <span class="w-12 text-right tabular-nums text-slate-600">{{ $row['share_percent'] }}%</span>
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
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Store</th>
                        <th class="px-4 py-3 text-right">Price</th>
                        <th class="px-4 py-3 text-right">Clicks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($topListings as $idx => $row)
                        @php($listing = $row['listing'])
                        <tr>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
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
                                <x-store-badge :store="$listing->store" size="sm" name-class="text-xs font-semibold text-slate-800" />
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-700 tabular-nums">
                                {{ $listing->formattedNormalizedPricePkr() }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900 tabular-nums">
                                {{ number_format($row['clicks']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-6 text-center text-sm text-slate-500">
            No referral clicks recorded during this period yet.
        </div>
    @endif
</section>
@endsection
