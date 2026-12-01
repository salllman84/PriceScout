@extends('layouts.admin')

@section('title', 'Stores & Scraper Health')
@section('heading', 'Stores & Scraper Health')

@section('content')
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">All {{ $stores->count() }} Connected Stores</h2>
            <p class="text-xs text-slate-500">
                Includes latest scrape outcome, exact error diagnostics from the most recent failed run, and store-wide <code class="px-1 bg-slate-100 rounded">{encoded_url}</code> affiliate templates.
            </p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Store</th>
                    <th class="px-4 py-3">Active / Inactive</th>
                    <th class="px-4 py-3">Latest Scrape</th>
                    <th class="px-4 py-3 min-w-[260px]">Latest Error Details</th>
                    <th class="px-4 py-3 text-right">Clicks</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 min-w-[300px]">Store Affiliate Template</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @foreach ($stores as $store)
                    @php
                        $lastLog = $store->latestScrapeLog;
                        $lastFailedLog = $store->latestFailedScrapeLog;
                        $lastScrapedAt = $lastLog?->finished_at ?? $lastLog?->started_at;
                        if (! $lastScrapedAt && $store->last_listing_scraped_at) {
                            $lastScrapedAt = \Illuminate\Support\Carbon::parse($store->last_listing_scraped_at);
                        }
                    @endphp
                    <tr class="align-top hover:bg-slate-50/70">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <x-store-badge :store="$store" size="sm" :show-currency="true" name-class="font-semibold text-slate-900" />
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap tabular-nums text-xs">
                            <span class="font-semibold text-emerald-700">{{ number_format((int) $store->active_listings_count) }}</span>
                            <span class="text-slate-400 mx-0.5">/</span>
                            <span class="text-slate-500">{{ number_format((int) $store->inactive_listings_count) }}</span>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap text-xs">
                            @if ($lastScrapedAt)
                                <div class="text-slate-700 font-medium" title="{{ $lastScrapedAt->toIso8601String() }}">
                                    {{ $lastScrapedAt->diffForHumans() }}
                                </div>
                            @else
                                <div class="text-slate-400">Never</div>
                            @endif

                            @if ($lastLog)
                                <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $lastLog->status === 'success' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $lastLog->status }} ({{ $lastLog->items_found }} found)
                                </span>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-xs max-w-sm">
                            @if ($lastFailedLog && $lastFailedLog->error_details)
                                <div class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-rose-800 break-words">
                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-rose-600 mb-0.5">
                                        Failed {{ $lastFailedLog->started_at?->diffForHumans() }}
                                    </div>
                                    {{ $lastFailedLog->error_details }}
                                </div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-slate-900">
                            {{ number_format((int) ($store->total_clicks ?? 0)) }}
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.stores.toggle', $store) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border transition cursor-pointer {{ $store->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
                                >
                                    {{ $store->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>

                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.stores.affiliate', $store) }}" class="flex items-center gap-2">
                                @csrf
                                <input
                                    type="text"
                                    name="affiliate_url_template"
                                    value="{{ $store->affiliate_url_template }}"
                                    placeholder="https://partner.example/track?url={encoded_url}"
                                    class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none"
                                >
                                <button
                                    type="submit"
                                    class="min-h-[34px] px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer shrink-0"
                                >
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
