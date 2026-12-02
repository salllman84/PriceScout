@extends('layouts.app')

@section('title', 'Price Drops & Best Tech Deals in Pakistan | PriceScout')
@section('canonical_url', route('deals'))
@section('meta_description', 'Browse recent PKR price drops and the largest multi-store tech savings across 12 Pakistani and international online stores.')

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex-1">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 mb-4" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900">Price Drops &amp; Deals</span>
    </nav>

    {{-- Page Heading --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                {{ $isFallbackSavings ? 'Top Multi-Store Deals' : 'Recent Price Drops' }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                @if ($isFallbackSavings)
                    Showing the biggest PKR price gaps across competing stores while we wait for new price drops between scrapes.
                @else
                    Verified lower PKR prices detected across 12 stores, sorted newest drops first.
                @endif
            </p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold tabular-nums {{ $totalPriceDrops > 0 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }} self-start sm:self-auto">
            @if ($totalPriceDrops > 0)
                {{ number_format($totalPriceDrops) }} {{ \Illuminate\Support\Str::plural('price drop', $totalPriceDrops) }} tracked
            @else
                Multi-store savings view
            @endif
        </span>
    </div>

    {{-- Department Filter Tabs --}}
    <div class="mb-6 flex items-center gap-2 overflow-x-auto pb-2" aria-label="Filter deals by department">
        <a
            href="{{ route('deals') }}"
            class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition shrink-0 {{ $activeDepartment === null ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-700' }}"
        >
            All Departments
        </a>

        @foreach ($departments as $slug => $meta)
            <a
                href="{{ route('deals', ['department' => $slug]) }}"
                class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs sm:text-sm font-medium border transition shrink-0 {{ $activeDepartment === $slug ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-700' }}"
            >
                {{ $meta['label'] }}
            </a>
        @endforeach
    </div>

    @if (!empty($sponsoredProducts) && $sponsoredProducts->isNotEmpty())
        <section aria-label="Sponsored Deal Placements" class="mb-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-800">Sponsored Placements</h2>
                <span class="text-[11px] text-slate-400">Scheduled merchant promotions</span>
            </div>
            <div class="space-y-4">
                @foreach ($sponsoredProducts as $sponsoredProduct)
                    <x-product-card :product="$sponsoredProduct" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($products->total() > 0)
        <p class="text-sm text-slate-600 mb-5">
            Showing <span class="font-semibold text-slate-900">{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('deal', $products->total()) }}</span>
            @if ($activeDepartment && isset($departments[$activeDepartment]))
                in {{ $departments[$activeDepartment]['label'] }}
            @endif
        </p>

        <div class="space-y-5">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <x-ad-slot slot="deals-mid" />

        @if ($products->hasPages())
            <div class="mt-8">
                {{ $products->links() }}
            </div>
        @endif
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
            <h2 class="text-xl font-bold text-slate-900">No deals found yet</h2>
            <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">
                Run a scrape or browse our departments to compare active tech listings across 12 stores.
            </p>
            <div class="mt-6">
                <a href="{{ route('home') }}" class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">
                    Browse All Categories
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
