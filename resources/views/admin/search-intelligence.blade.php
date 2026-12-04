@extends('layouts.admin')

@php
    $canManage = auth()->user()->hasPermission('search.manage');
@endphp

@section('title', 'Search Intelligence & Synonyms')
@section('heading', 'Search Intelligence & Synonym Dictionary')

@section('content')

{{-- Window Filter + Summary KPIs --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <p class="text-xs sm:text-sm text-slate-600">
        Track unmet shopper queries and configure automatic synonym &amp; typo rewrites for <code class="text-indigo-700">/search</code>.
    </p>
    <div class="flex items-center gap-1.5 bg-white border border-slate-200 rounded-xl p-1">
        @foreach ([7 => '7 Days', 14 => '14 Days', 30 => '30 Days'] as $optDays => $optLabel)
            <a
                href="{{ route('admin.search.index', ['days' => $optDays]) }}"
                class="px-3 py-1 rounded-lg text-xs font-semibold transition {{ $days === $optDays ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
            >
                {{ $optLabel }}
            </a>
        @endforeach
    </div>
</div>

<section class="grid grid-cols-1 sm:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tracked Searches ({{ $days }}d)</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($totalSearches) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-rose-600">Zero-Result Queries</div>
        <div class="mt-1 text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($zeroResultSearches) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Zero-Result Rate</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $zeroRatePct }}%</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Active Synonyms</div>
        <div class="mt-1 text-2xl font-bold text-indigo-700 tabular-nums">{{ $synonyms->where('is_active', true)->count() }}</div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Zero-Result Demand Tracker --}}
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden min-w-0">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Top Zero-Result Demand Gaps</h2>
            <p class="text-xs text-slate-500 mt-0.5">Queries shoppers searched for that returned 0 matching products.</p>
        </div>

        @if ($topZeroResultQueries->isEmpty())
            <p class="p-5 text-xs text-slate-500">No zero-result queries logged in the selected window.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($topZeroResultQueries as $row)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 truncate">“{{ $row->normalized_query }}”</div>
                            <div class="text-slate-500 mt-0.5">
                                {{ $row->department_slug ?: 'All departments' }}
                                @if ($row->avg_budget)
                                    · Avg budget Rs. {{ number_format((float) $row->avg_budget, 0) }}
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold tabular-nums">
                                {{ number_format((int) $row->search_count) }}x
                            </span>
                            @if ($canManage)
                                <a
                                    href="{{ route('admin.search.index', ['days' => $days, 'term' => $row->normalized_query]) }}#add-synonym"
                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold whitespace-nowrap"
                                >
                                    Map Synonym
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Top Searched Queries --}}
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden min-w-0">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Most Frequent Queries ({{ $days }}d)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Overall search velocity and average matching products per query.</p>
        </div>

        @if ($topPopularQueries->isEmpty())
            <p class="p-5 text-xs text-slate-500">No searches recorded yet.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($topPopularQueries as $row)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                        <span class="font-semibold text-slate-800 truncate">“{{ $row->normalized_query }}”</span>
                        <div class="flex items-center gap-3 shrink-0 text-slate-500 tabular-nums">
                            <span>{{ number_format((float) $row->avg_results, 1) }} avg results</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-800 font-bold">
                                {{ number_format((int) $row->search_count) }}x
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- Side-by-Side Comparison Telemetry --}}
<section class="mt-6 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="flex items-center justify-between gap-3 mb-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Top Compared Product Pairs</h2>
            <p class="text-xs text-slate-500">Most frequent shopper side-by-side product comparisons (bot traffic excluded).</p>
        </div>
        <span class="text-xs text-slate-400">Canonical pair telemetry</span>
    </div>
    @if (($topComparedPairs ?? collect())->isEmpty())
        <p class="text-sm text-slate-500 py-4 text-center">No product comparisons recorded yet.</p>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
            @foreach ($topComparedPairs as $pair)
                <a
                    href="{{ route('compare.versus', ['slugA' => $pair->slug_a, 'slugB' => $pair->slug_b]) }}"
                    target="_blank"
                    class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl bg-slate-50 hover:bg-indigo-50 border border-slate-200 transition"
                >
                    <span class="font-semibold text-slate-800 truncate">{{ $pair->slug_a }} vs {{ $pair->slug_b }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-bold tabular-nums shrink-0">{{ number_format($pair->compare_count) }}</span>
                </a>
            @endforeach
        </div>
    @endif
</section>

{{-- Synonym Dictionary Management --}}
<section id="add-synonym" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-base font-bold text-slate-900">Search Synonym &amp; Typo Rewrite Dictionary</h2>
        <p class="text-xs text-slate-500 mt-0.5">
            Cached for 30 minutes and automatically invalidated on updates or catalog clear.
        </p>
    </div>

    @if ($canManage)
        <form method="POST" action="{{ route('admin.search.synonyms.store') }}" class="p-5 bg-slate-50 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            @csrf
            <div>
                <label for="synonym-term" class="block text-xs font-semibold text-slate-700 mb-1">Shopper Term / Typo</label>
                <input
                    id="synonym-term"
                    type="text"
                    name="term"
                    required
                    value="{{ old('term', $prefillTerm) }}"
                    placeholder="e.g. handsfree, vga, grafic card"
                    class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:border-indigo-500 focus:outline-none"
                >
            </div>
            <div>
                <label for="synonym-replacement" class="block text-xs font-semibold text-slate-700 mb-1">Canonical Replacement</label>
                <input
                    id="synonym-replacement"
                    type="text"
                    name="replacement"
                    required
                    value="{{ old('replacement') }}"
                    placeholder="e.g. earphones, gpu, graphics card"
                    class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:border-indigo-500 focus:outline-none"
                >
            </div>
            <div>
                <button type="submit" class="w-full sm:w-auto min-h-[38px] px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                    Add Synonym Rule
                </button>
            </div>
        </form>
    @endif

    <div class="divide-y divide-slate-100">
        @forelse ($synonyms as $synonym)
            <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs {{ $synonym->is_active ? '' : 'bg-slate-50/70 opacity-75' }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-mono font-semibold text-slate-800">{{ $synonym->term }}</span>
                    <span class="text-slate-400">→</span>
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 font-mono font-semibold text-indigo-800">{{ $synonym->replacement }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $synonym->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $synonym->is_active ? 'Active' : 'Paused' }}
                    </span>
                </div>

                @if ($canManage)
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.search.synonyms.toggle', $synonym) }}">
                            @csrf
                            <button
                                type="submit"
                                class="px-3 py-1 rounded-lg border font-semibold cursor-pointer {{ $synonym->is_active ? 'border-amber-200 text-amber-800 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}"
                            >
                                {{ $synonym->is_active ? 'Pause' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.search.synonyms.destroy', $synonym) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="px-3 py-1 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 font-semibold cursor-pointer"
                            >
                                Delete
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="p-5 text-xs text-slate-500">No search synonyms configured yet.</p>
        @endforelse
    </div>
</section>
@endsection
