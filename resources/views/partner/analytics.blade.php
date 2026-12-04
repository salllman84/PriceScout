@extends('layouts.partner')

@section('title', 'Traffic & Statements')
@section('heading', 'Referral Click Traffic & Billing Statements')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="inline-flex items-center rounded-xl bg-white border border-slate-200 p-1 self-start">
        @foreach (['7d' => 'Last 7 Days', '30d' => 'Last 30 Days', 'all' => 'All-Time'] as $key => $label)
            <a
                href="{{ route('partner.analytics', ['period' => $key]) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ $period === $key ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a
            href="{{ route('partner.statement', ['range' => $period, 'format' => 'html']) }}"
            target="_blank"
            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold transition"
        >
            HTML / PDF Statement ↗
        </a>
        <a
            href="{{ route('partner.statement', ['range' => $period, 'format' => 'csv']) }}"
            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold transition"
        >
            Download CSV Statement
        </a>
    </div>
</div>

<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Valid Billable Clicks ({{ strtoupper($period) }})</div>
        <div class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($billableClicks) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-amber-800">Filtered Bot / Duplicate Clicks</div>
        <div class="mt-1 text-2xl font-bold text-amber-900 tabular-nums">{{ number_format($filteredClicks) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Estimated Statement Total</div>
        <div class="mt-1 text-2xl font-bold text-indigo-700 tabular-nums">Rs. {{ number_format($estimatedBillPkr, 2) }}</div>
    </div>
</section>

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-base font-bold text-slate-900">Top Referred Products for {{ $store->name }}</h2>
    </div>

    @if ($topListings !== [])
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">#</th>
                        <th class="px-4 py-3 whitespace-nowrap">Product / Listing</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Current PKR</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Valid Billable Clicks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($topListings as $idx => $row)
                        @php($listing = $row['listing'])
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-400 tabular-nums whitespace-nowrap">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 text-xs sm:text-sm font-medium text-slate-900 max-w-lg truncate">
                                @if ($listing->product?->slug)
                                    <a href="{{ route('product.show', $listing->product->slug) }}" target="_blank" class="hover:text-teal-700">
                                        {{ $row['title'] }}
                                    </a>
                                @else
                                    {{ $row['title'] }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700 tabular-nums text-xs sm:text-sm whitespace-nowrap">
                                {{ $listing->formattedNormalizedPricePkr() }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums text-xs sm:text-sm whitespace-nowrap">
                                {{ number_format($row['clicks']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-8 text-center text-sm text-slate-500">
            No billable referral clicks recorded for {{ $store->name }} in this window yet.
        </div>
    @endif
</section>
@endsection
