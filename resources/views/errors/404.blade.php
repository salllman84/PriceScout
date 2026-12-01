@extends('layouts.app')

@section('title', '404 — Page Not Found | PriceScout')

@section('content')
<div class="flex-1 flex flex-col items-center justify-center px-4 py-14 sm:py-20">
    <div class="w-full max-w-xl mx-auto text-center bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 shadow-xs">
        <div class="inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-indigo-50 text-indigo-700 text-sm font-bold tracking-wide mb-4">
            404 · Page Not Found
        </div>

        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
            We couldn't find that page
        </h1>

        <p class="mt-2 text-sm sm:text-base text-slate-600">
            Search for a tech product below or jump straight into any department to compare prices across 12 stores.
        </p>

        {{-- Embedded Search Bar with Autocomplete --}}
        <form action="{{ route('search') }}" method="GET" role="search" data-autocomplete-form class="mt-6 relative">
            <div class="flex flex-col sm:flex-row gap-2 bg-slate-50 p-1.5 rounded-2xl border border-slate-200 focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                <input
                    type="search"
                    name="q"
                    autocomplete="off"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    placeholder="Search products or budgets… e.g., headset under 5000"
                    aria-label="Search products or budgets"
                    class="flex-1 min-h-[44px] px-3 py-1.5 text-base text-slate-900 placeholder:text-slate-400 bg-transparent focus:outline-none"
                >
                <button
                    type="submit"
                    class="min-h-[44px] px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition cursor-pointer shrink-0"
                >
                    Search
                </button>
            </div>
            <div
                data-autocomplete-dropdown
                role="listbox"
                class="hidden text-left absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden z-40"
            ></div>
        </form>

        {{-- 5 Parent Departments Quick Links --}}
        <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
            @foreach (config('categories.departments', []) as $slug => $meta)
                <a
                    href="{{ route('department.show', ['department' => $slug]) }}"
                    class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition"
                >
                    {{ $meta['label'] }}
                </a>
            @endforeach
        </div>

        <div class="mt-7">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition"
            >
                ← Back to Home
            </a>
        </div>
    </div>
</div>
@endsection
