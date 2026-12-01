@extends('layouts.app')

@section('title', ($query !== '' ? $query.' — ' : '').'Search | PriceScout')

@section('content')
{{-- Sticky Search Header --}}
<header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 shrink-0 self-start sm:self-auto">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
            </span>
            <span class="text-xl font-bold tracking-tight text-slate-900">
                Price<span class="text-indigo-600">Scout</span>
            </span>
        </a>

        <form action="{{ route('search') }}" method="GET" role="search" class="flex-1 flex gap-2">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <div class="relative flex-1 flex items-center bg-slate-50 rounded-xl border border-slate-200 focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                <span class="pl-3 pr-2 text-slate-400 pointer-events-none" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                    </svg>
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Search computer accessories…"
                    aria-label="Search for a product"
                    class="w-full min-h-[44px] py-1.5 pr-3 text-base text-slate-900 placeholder:text-slate-400 bg-transparent focus:outline-none"
                >
            </div>
            <button
                type="submit"
                class="min-h-[44px] px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition cursor-pointer shrink-0"
            >
                Search
            </button>
        </form>
    </div>
</header>

<div class="max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 flex-1">
    @if (! $hasPriceData)
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <h1 class="text-lg font-semibold text-slate-900">Price Data Unavailable</h1>
            <p class="mt-2 text-sm text-slate-600">
                We're updating our price data. Please try again shortly.
            </p>
        </div>
    @elseif ($query === '')
        {{-- Empty Query Prompt --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-10 text-center">
            <h1 class="text-lg font-semibold text-slate-900">What accessory are you looking for?</h1>
            <p class="mt-2 text-sm text-slate-600">
                Type a brand, model number, or keyword above, or pick a popular search below.
            </p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                @foreach ($quickSearches as $suggestion)
                    <a
                        href="{{ route('search', ['q' => $suggestion]) }}"
                        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-sm font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60 transition"
                    >
                        {{ $suggestion }}
                    </a>
                @endforeach
            </div>
        </div>
    @elseif ($products && $products->total() > 0)
        {{-- Results Summary & Sort Toggle --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <p class="text-sm text-slate-600 break-words min-w-0">
                <span class="font-semibold text-slate-900">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                found for
                <span class="font-semibold text-slate-900">“{{ $query }}”</span>
            </p>

            <div class="inline-flex items-center rounded-xl bg-white border border-slate-200 p-1 self-start sm:self-auto" role="group" aria-label="Sort by price">
                <a
                    href="{{ route('search', ['q' => $query, 'sort' => 'price_asc']) }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'price_asc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Price: Low to High
                </a>
                <a
                    href="{{ route('search', ['q' => $query, 'sort' => 'price_desc']) }}"
                    class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition {{ $sort === 'price_desc' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Price: High to Low
                </a>
            </div>
        </div>

        {{-- Product Comparison Cards --}}
        <div class="space-y-5">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        {{-- Pagination --}}
        @if ($products->hasPages())
            <div class="mt-8">
                {{ $products->links() }}
            </div>
        @endif
    @else
        {{-- Empty / No-Results State --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400 mb-4" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
            </div>
            <h1 class="text-lg font-semibold text-slate-900 break-words">
                No products found for “{{ $query }}”
            </h1>
            <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">
                Try a different brand, model number, or shorter keyword—or explore one of these popular comparisons:
            </p>

            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                @foreach ($quickSearches as $suggestion)
                    <a
                        href="{{ route('search', ['q' => $suggestion]) }}"
                        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-sm font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60 transition"
                    >
                        {{ $suggestion }}
                    </a>
                @endforeach
            </div>

            <div class="mt-6">
                <a href="{{ route('home') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    ← Back to Home
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
