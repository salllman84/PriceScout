@extends('layouts.app')

@section('title', $seoTitle)
@section('meta_description', $metaDescription)
@section('canonical_url', $canonicalUrl)
@section('meta_robots', $isVersusSeo ? 'index, follow' : 'noindex, follow')

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6 flex-1">
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900">Side-by-Side Compare</span>
    </nav>

    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                @if ($isVersusSeo && $items->count() === 2)
                    {{ $items[0]['title'] }} vs {{ $items[1]['title'] }}
                @else
                    Side-by-Side Product Price &amp; Spec Comparison
                @endif
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Live normalized PKR prices, multi-store availability, reliability scores, and hardware specs side-by-side.
            </p>
        </div>

        @if ($items->count() === 2 && ! $isVersusSeo)
            <a
                href="{{ route('compare.versus', ['slugA' => $items[0]['slug'], 'slugB' => $items[1]['slug']]) }}"
                class="inline-flex items-center px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold border border-indigo-200 shrink-0"
            >
                Permalink VS Page ↗
            </a>
        @endif
    </header>

    @if ($items->count() < 2)
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center space-y-3 shadow-xs">
            <h2 class="text-lg font-bold text-slate-900">Select at least 2 products to compare</h2>
            <p class="text-sm text-slate-600 max-w-lg mx-auto">
                Click the <strong>+ Compare</strong> button on any product card across search results, department listings, or product pages to add up to 4 items to your comparison tray.
            </p>
            <div class="pt-2">
                <a href="{{ route('home') }}" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">
                    Browse Products
                </a>
            </div>
        </div>
    @else
        <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/70">
                    <tr class="align-top">
                        <th class="w-40 px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Attribute
                        </th>
                        @foreach ($items as $item)
                            @php($product = $item['product'])
                            <th class="min-w-[220px] px-5 py-5 text-left align-top border-l border-slate-100 {{ $item['is_cheapest_overall'] ? 'bg-emerald-50/40' : '' }}">
                                <div class="space-y-3">
                                    <a href="{{ route('product.show', $product->slug) }}" class="block h-32 rounded-2xl bg-slate-50 border border-slate-100 p-2 flex items-center justify-center overflow-hidden hover:border-indigo-300 transition">
                                        @if ($item['image_url'])
                                            <img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" class="max-h-full max-w-full object-contain">
                                        @else
                                            <span class="text-xs font-semibold text-slate-400">No Image</span>
                                        @endif
                                    </a>

                                    <div>
                                        <a href="{{ route('product.show', $product->slug) }}" class="text-sm sm:text-base font-bold text-slate-900 hover:text-indigo-700 leading-snug block">
                                            {{ $item['title'] }}
                                        </a>
                                        @if ($item['is_cheapest_overall'])
                                            <span class="mt-1.5 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                Lowest Price Option
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-semibold text-slate-600 bg-slate-50/40">Lowest Price (PKR)</th>
                        @foreach ($items as $item)
                            <td class="px-5 py-3.5 border-l border-slate-100 {{ $item['is_cheapest_overall'] ? 'bg-emerald-50/40' : '' }}">
                                <div class="text-lg font-extrabold tabular-nums {{ $item['is_cheapest_overall'] ? 'text-emerald-700' : 'text-slate-900' }}">
                                    Rs. {{ number_format($item['min_price_pkr'], 0) }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    at {{ $item['cheapest']->store->name }}
                                    @if (isset($storeScores[$item['cheapest']->store_id]))
                                        @php($stScore = $storeScores[$item['cheapest']->store_id])
                                        <span class="ml-1 font-semibold text-amber-700" title="{{ $stScore['tooltip'] }}">★ {{ $stScore['label'] }}</span>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>

                    <tr>
                        <th class="px-5 py-3 text-left font-semibold text-slate-600 bg-slate-50/40">Store Coverage</th>
                        @foreach ($items as $item)
                            <td class="px-5 py-3 border-l border-slate-100 text-slate-800 font-medium tabular-nums">
                                {{ $item['store_count'] }} {{ \Illuminate\Support\Str::plural('store', $item['store_count']) }}
                            </td>
                        @endforeach
                    </tr>

                    <tr>
                        <th class="px-5 py-3 text-left font-semibold text-slate-600 bg-slate-50/40">Price Spread</th>
                        @foreach ($items as $item)
                            <td class="px-5 py-3 border-l border-slate-100 tabular-nums text-slate-700">
                                @if ($item['spread_pkr'] > 0)
                                    Up to Rs. {{ number_format($item['spread_pkr'], 0) }} gap
                                @else
                                    Single price tier
                                @endif
                            </td>
                        @endforeach
                    </tr>

                    <tr>
                        <th class="px-5 py-3 text-left font-semibold text-slate-600 bg-slate-50/40">Market Intelligence</th>
                        @foreach ($items as $item)
                            <td class="px-5 py-3 border-l border-slate-100">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-800 tabular-nums">
                                        Deal Score {{ (int) ($item['intel']['deal_quality_score'] ?? 0) }}/100
                                    </span>
                                    @if (!empty($item['intel']['is_all_time_low']))
                                        <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-teal-600 text-white">
                                            All-Time Low
                                        </span>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>

                    @foreach ([
                        'brand' => 'Brand',
                        'model' => 'Model',
                        'department' => 'Department',
                        'category' => 'Category',
                        'variant' => 'Variant / Spec',
                        'pta_status' => 'PTA Status',
                    ] as $specKey => $specLabel)
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold text-slate-600 bg-slate-50/40">{{ $specLabel }}</th>
                            @foreach ($items as $item)
                                <td class="px-5 py-3 border-l border-slate-100 text-slate-800">
                                    {{ $item['specs'][$specKey] }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach

                    <tr>
                        <th class="px-5 py-4 text-left font-semibold text-slate-600 bg-slate-50/40">Direct Store Link</th>
                        @foreach ($items as $item)
                            <td class="px-5 py-4 border-l border-slate-100">
                                <a
                                    href="{{ route('out', $item['cheapest']) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $item['is_cheapest_overall'] ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}"
                                >
                                    Visit Cheapest Store →
                                </a>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
