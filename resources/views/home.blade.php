@extends('layouts.app')

@section('title', 'PriceScout — Compare Computer Accessory Prices')

@section('content')
<div class="flex-1 flex flex-col items-center justify-center px-4 py-12 sm:py-16">
    <div class="w-full max-w-2xl mx-auto text-center">
        {{-- Brand Logo & Tagline --}}
        <div class="inline-flex items-center justify-center gap-2.5 mb-3">
            <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-600 text-white shadow-xs" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
            </span>
            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                Price<span class="text-indigo-600">Scout</span>
            </h1>
        </div>

        <p class="text-base sm:text-lg text-slate-600 mb-8">
            Compare computer accessory prices across Pakistani &amp; international stores—sorted lowest first.
        </p>

        @if (! $hasPriceData)
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                We're updating our price data. Please try again shortly.
            </div>
        @endif

        {{-- Prominent Centered Search Bar --}}
        <form action="{{ route('search') }}" method="GET" role="search" class="w-full">
            <div class="flex flex-col sm:flex-row gap-2.5 bg-white p-2 rounded-2xl border border-slate-200 shadow-sm focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                <div class="relative flex-1 flex items-center">
                    <span class="pl-3 pr-2 text-slate-400 pointer-events-none" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        name="q"
                        autofocus
                        required
                        placeholder="Search for a product… e.g., Logitech B100, Razer DeathAdder"
                        aria-label="Search for a product"
                        class="w-full min-h-[44px] py-2 pr-3 text-base text-slate-900 placeholder:text-slate-400 bg-transparent focus:outline-none"
                    >
                </div>
                <button
                    type="submit"
                    class="min-h-[44px] px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-semibold text-base transition cursor-pointer shrink-0"
                >
                    Search
                </button>
            </div>
        </form>

        {{-- Quick-Search Chips --}}
        <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
            <span class="text-xs font-medium text-slate-500 mr-1">Popular searches:</span>
            @foreach ($quickSearches as $suggestion)
                <a
                    href="{{ route('search', ['q' => $suggestion]) }}"
                    class="inline-flex items-center px-3 py-1.5 rounded-full text-xs sm:text-sm font-medium bg-white border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 hover:bg-indigo-50/60 transition"
                >
                    {{ $suggestion }}
                </a>
            @endforeach
        </div>

        {{-- Subtle Active Store Indicator --}}
        @if ($stores->isNotEmpty())
            <div class="mt-10 pt-6 border-t border-slate-200/80">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400 mb-3">
                    Comparing prices across {{ $stores->count() }} active stores
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    @foreach ($stores as $store)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200/80 text-xs font-medium text-slate-600">
                            <span>{{ $store->name }}</span>
                            <span class="text-[11px] font-semibold text-slate-400">{{ $store->currency }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
