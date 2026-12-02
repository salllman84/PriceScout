@extends('layouts.admin')

@php
    $actor = auth()->user();
    $canFeature = $actor->hasPermission('featured.manage');
    $canAffiliate = $actor->hasPermission('affiliates.manage');
    $canModerate = $actor->hasPermission('catalog.moderate');
@endphp

@section('title', $canAffiliate ? 'Products & Affiliates' : 'Products & Catalog')
@section('heading', $canAffiliate ? 'Products & Custom Affiliate Overrides' : 'Products & Catalog Moderation')

@section('content')

{{-- Search & Filters --}}
<form method="GET" action="{{ route('admin.products.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
    <div class="sm:col-span-2">
        <label for="admin-prod-q" class="block text-xs font-semibold text-slate-600 mb-1">Search Product / Brand / Model</label>
        <input
            id="admin-prod-q"
            type="search"
            name="q"
            value="{{ $query }}"
            placeholder="e.g. RTX 4060, iPhone 16, G502..."
            class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
        >
    </div>

    <div>
        <label for="admin-prod-dept" class="block text-xs font-semibold text-slate-600 mb-1">Department</label>
        <select
            id="admin-prod-dept"
            name="department"
            class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
        >
            <option value="">All Departments</option>
            @foreach ($departments as $slug => $meta)
                <option value="{{ $slug }}" @selected($activeDepartment === $slug)>{{ $meta['label'] }}</option>
            @endforeach
        </select>
    </div>

    <div class="flex items-center justify-between gap-2">
        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
            <input type="checkbox" name="featured" value="1" @checked($onlyFeatured) class="w-4 h-4 rounded border-slate-300 text-indigo-600">
            <span>Featured only</span>
        </label>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
            Filter
        </button>
    </div>
</form>

<div class="space-y-4">
    @foreach ($products as $product)
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('product.show', $product->slug) }}" target="_blank" class="text-base font-bold text-slate-900 hover:text-indigo-700">
                            {{ $product->displayTitle() }}
                        </a>
                        @if ($product->isCurrentlySponsored())
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                                Sponsored Active (Priority {{ (int) $product->sponsored_priority }})
                            </span>
                        @elseif ($product->is_featured)
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                Sponsored (Scheduled / Expired)
                            </span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        <span class="font-mono font-semibold text-slate-700">#{{ $product->id }}</span>
                        @if ($product->slug)
                            · <span class="font-mono text-slate-500">{{ $product->slug }}</span>
                        @endif
                        · {{ $product->department ?? 'uncategorized' }} / {{ $product->category ?? 'general' }}
                        @if ($product->variant_key)
                            · {{ $product->variant_key }}
                        @endif
                        · {{ $product->listings->count() }} {{ \Illuminate\Support\Str::plural('listing', $product->listings->count()) }}
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canModerate)
                        <form method="POST" action="{{ route('admin.products.merge', $product) }}" class="flex items-center gap-1.5">
                            @csrf
                            <input
                                type="text"
                                name="target_identifier"
                                required
                                placeholder="Merge into target ID or slug"
                                class="w-44 sm:w-52 min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                            >
                            <button
                                type="submit"
                                class="min-h-[32px] px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold cursor-pointer"
                            >
                                Merge into Target
                            </button>
                        </form>
                    @endif

                    @if ($canFeature)
                        <form method="POST" action="{{ route('admin.products.featured', $product) }}">
                            @csrf
                            <button
                                type="submit"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $product->is_featured ? 'bg-amber-100 text-amber-900 border-amber-300 hover:bg-amber-200' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}"
                            >
                                {{ $product->is_featured ? 'Unfeature' : 'Mark Sponsored' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($canFeature)
                <form method="POST" action="{{ route('admin.products.featured', $product) }}" class="px-5 py-2.5 bg-amber-50/40 border-b border-slate-100 flex flex-wrap items-center gap-2 text-xs">
                    @csrf
                    <input type="hidden" name="mode" value="schedule">
                    <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 cursor-pointer mr-1">
                        <input type="checkbox" name="is_featured" value="1" @checked($product->is_featured) class="w-3.5 h-3.5 rounded border-slate-300 text-amber-600">
                        <span>Sponsored Enabled</span>
                    </label>
                    <label class="text-slate-500">Start:</label>
                    <input
                        type="datetime-local"
                        name="sponsored_starts_at"
                        value="{{ $product->sponsored_starts_at?->format('Y-m-d\TH:i') }}"
                        class="min-h-[30px] px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs"
                    >
                    <label class="text-slate-500">End:</label>
                    <input
                        type="datetime-local"
                        name="sponsored_ends_at"
                        value="{{ $product->sponsored_ends_at?->format('Y-m-d\TH:i') }}"
                        class="min-h-[30px] px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs"
                    >
                    <label class="text-slate-500">Priority:</label>
                    <input
                        type="number"
                        name="sponsored_priority"
                        min="0"
                        max="255"
                        value="{{ (int) $product->sponsored_priority }}"
                        class="w-16 min-h-[30px] px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs tabular-nums"
                    >
                    <button type="submit" class="min-h-[30px] px-3 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold cursor-pointer">
                        Save Schedule
                    </button>
                </form>
            @endif

            <div class="divide-y divide-slate-100">
                @foreach ($product->listings as $listing)
                    <div class="px-5 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs {{ $listing->is_active ? '' : 'bg-slate-50/80 opacity-75' }}">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-store-badge :store="$listing->store" size="sm" name-class="font-semibold text-slate-900" />
                                <span class="font-bold text-emerald-700 tabular-nums">{{ $listing->formattedNormalizedPricePkr() }}</span>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-600 tabular-nums">{{ number_format((int) $listing->outbound_clicks) }} clicks</span>
                                @if ($listing->match_locked)
                                    <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold border border-indigo-200">Match Locked</span>
                                @endif
                                @unless ($listing->is_active)
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-semibold">Inactive</span>
                                @endunless
                            </div>
                            <div class="text-slate-500 truncate">{{ $listing->raw_title }}</div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($canAffiliate)
                                <form method="POST" action="{{ route('admin.listings.affiliate', $listing) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input
                                        type="text"
                                        name="custom_affiliate_url"
                                        value="{{ $listing->custom_affiliate_url }}"
                                        placeholder="Custom per-listing affiliate URL override"
                                        class="w-56 sm:w-64 min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                                    >
                                    <button type="submit" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                        Save Link
                                    </button>
                                </form>
                            @endif

                            @if ($canModerate)
                                @if ($product->listings->count() >= 2)
                                    <form method="POST" action="{{ route('admin.listings.split', $listing) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="min-h-[32px] px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold cursor-pointer"
                                        >
                                            Split to Standalone
                                        </button>
                                    </form>
                                @endif

                                @if ($listing->match_locked)
                                    <form method="POST" action="{{ route('admin.listings.unlock', $listing) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="min-h-[32px] px-2.5 py-1 rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50 font-semibold cursor-pointer"
                                        >
                                            Unlock Match
                                        </button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.listings.toggle', $listing) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="min-h-[32px] px-2.5 py-1 rounded-lg border font-semibold cursor-pointer {{ $listing->is_active ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}"
                                    >
                                        {{ $listing->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

@if ($products->hasPages())
    <div>{{ $products->links() }}</div>
@endif
@endsection
