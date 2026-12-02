@props(['product'])

@php
    $listings = $product->listings;
    $storeCount = $listings->pluck('store_id')->unique()->count();
    $cheapest = $listings->first();
    $minPrice = $listings->isNotEmpty() ? (float) $listings->min('normalized_price_pkr') : 0;
    $maxPrice = $listings->isNotEmpty() ? (float) $listings->max('normalized_price_pkr') : 0;
    $savings = round($maxPrice - $minPrice, 0);
    $displayTitle = $product->displayTitle();
    $imageUrl = $product->image_url ?: ($cheapest?->image_url);
    $categoryLabel = $product->category ? (config("categories.items.{$product->category}.label") ?? ucfirst($product->category)) : null;
    $departmentSlug = $product->department ?? ($product->category ? config("categories.items.{$product->category}.department") : null);
    $ptaLabel = $product->ptaLabel();
    $priceDrop = $product->priceDropAmount();
    $productUrl = $product->slug ? route('product.show', $product->slug) : null;
    $dealScore = $product->getAttribute('deal_quality_score');
    $isAllTimeLow = (bool) $product->getAttribute('is_all_time_low');
    $isInflatedDiscount = (bool) $product->getAttribute('is_inflated_discount');
@endphp

<article class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    {{-- Product Header --}}
    <div class="flex flex-col sm:flex-row gap-4 sm:gap-5 p-4 sm:p-6 border-b border-slate-100">
        @if ($productUrl)
            <a href="{{ $productUrl }}" class="w-full sm:w-28 h-40 sm:h-28 shrink-0 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-center overflow-hidden p-2 hover:border-indigo-300 transition">
        @else
            <div class="w-full sm:w-28 h-40 sm:h-28 shrink-0 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-center overflow-hidden p-2">
        @endif
            @if ($imageUrl)
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $displayTitle }}"
                    loading="lazy"
                    class="max-h-full max-w-full object-contain"
                    onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                >
            @endif
            <div class="{{ $imageUrl ? 'hidden' : '' }} flex flex-col items-center justify-center text-slate-300" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75a1.5 1.5 0 00-1.5 1.5v13.5A1.5 1.5 0 003.75 21z" />
                </svg>
            </div>
        @if ($productUrl)
            </a>
        @else
            </div>
        @endif

        <div class="flex-1 min-w-0 flex flex-col justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-semibold text-slate-900 leading-snug break-words">
                    @if ($productUrl)
                        <a href="{{ $productUrl }}" class="hover:text-indigo-700 transition">
                            {{ $displayTitle }}
                        </a>
                    @else
                        {{ $displayTitle }}
                    @endif
                </h2>

                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    @if ($categoryLabel)
                        <a
                            href="{{ $departmentSlug ? route('department.show', ['department' => $departmentSlug, 'category' => $product->category]) : route('search', ['category' => $product->category]) }}"
                            class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition"
                        >
                            {{ $categoryLabel }}
                        </a>
                    @endif

                    @if ($product->brand)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                            {{ $product->brand }}
                        </span>
                    @endif

                    @if ($product->model_number)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-indigo-50 text-indigo-700">
                            Model: {{ $product->model_number }}
                        </span>
                    @endif

                    @if ($product->variant_key)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-800 text-white">
                            {{ $product->variant_key }}
                        </span>
                    @endif

                    @if ($ptaLabel)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $product->ptaBadgeClasses() }}">
                            {{ $ptaLabel }}
                        </span>
                    @endif

                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium {{ $storeCount >= 2 ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $storeCount }} {{ \Illuminate\Support\Str::plural('store', $storeCount) }}
                    </span>

                    @if ($product->isCurrentlySponsored())
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                            Sponsored
                        </span>
                    @endif

                    @if ($storeCount >= 2 && $savings > 0)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800">
                            Save Rs. {{ number_format($savings, 0) }}
                        </span>
                    @endif

                    @if ($priceDrop >= 1)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200 tabular-nums">
                            ↓ Dropped Rs. {{ number_format($priceDrop, 0) }}
                        </span>
                    @endif

                    @if ($isAllTimeLow)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-teal-600 text-white">
                            All-Time Low
                        </span>
                    @endif

                    @if ($isInflatedDiscount)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200" title="Recent drop follows an earlier price spike above the 30-day median">
                            Volatile Pricing
                        </span>
                    @endif

                    @if ($dealScore !== null)
                        @php
                            $dealScoreInt = (int) $dealScore;
                            $dealBadgeClasses = $dealScoreInt >= 75
                                ? 'bg-emerald-600 text-white'
                                : ($dealScoreInt >= 50
                                    ? 'bg-indigo-100 text-indigo-800 border border-indigo-200'
                                    : 'bg-slate-100 text-slate-700 border border-slate-200');
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold tabular-nums {{ $dealBadgeClasses }}">
                            Deal Score {{ $dealScoreInt }}/100
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                @if ($cheapest)
                    <p class="text-xs sm:text-sm text-slate-500">
                        Lowest price from
                        <span class="font-semibold text-emerald-700">{{ $cheapest->formattedNormalizedPricePkr() }}</span>
                        at <span class="font-medium text-slate-700">{{ $cheapest->store->name }}</span>
                    </p>
                @endif

                <div class="flex items-center gap-2 shrink-0">
                    @if ($product->slug)
                        <button
                            type="button"
                            data-compare-toggle
                            data-compare-slug="{{ $product->slug }}"
                            data-compare-title="{{ $displayTitle }}"
                            data-compare-image="{{ $imageUrl ?? '' }}"
                            aria-pressed="false"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition cursor-pointer shrink-0"
                        >
                            + Compare
                        </button>
                    @endif
                    @if ($productUrl)
                        <a href="{{ $productUrl }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            Product page →
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Store Offers (Always Ordered Lowest to Highest) --}}
    <div class="divide-y divide-slate-100">
        @foreach ($listings as $listing)
            @php
                $isLowest = (bool) ($listing->lowest_price ?? false);
            @endphp

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-6 py-3.5 {{ $isLowest ? 'bg-emerald-50/60' : 'bg-white hover:bg-slate-50/70' }} transition">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-store-badge :store="$listing->store" size="sm" name-class="text-sm sm:text-base font-semibold text-slate-900" />

                        @if ($listing->currency !== 'PKR')
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-600">
                                {{ $listing->currency }} → PKR
                            </span>
                        @endif

                        @if ($isLowest)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Lowest Price
                            </span>
                        @endif

                        @if ($listing->last_scraped_at)
                            <span class="text-[11px] text-slate-400">
                                Updated {{ $listing->last_scraped_at->diffForHumans() }}
                            </span>
                        @endif
                    </div>

                    <p class="mt-0.5 text-xs text-slate-500 line-clamp-1" title="{{ $listing->raw_title }}">
                        {{ $listing->raw_title }}
                    </p>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                    <div class="text-left sm:text-right">
                        <div class="text-base sm:text-lg font-bold tabular-nums {{ $isLowest ? 'text-emerald-700' : 'text-slate-900' }}">
                            {{ $listing->formattedNormalizedPricePkr() }}
                        </div>

                        @if ($listing->currency !== 'PKR')
                            <div class="text-xs text-slate-500 tabular-nums">
                                {{ $listing->formattedOriginalPrice() }} {{ $listing->currency }}
                            </div>
                        @endif
                    </div>

                    <a
                        href="{{ route('out', $listing) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl text-sm font-semibold transition shrink-0 {{ $isLowest ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}"
                    >
                        <span>Visit Store / Buy</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-4.5-6H21m0 0v7.5m0-7.5L10.5 14.5" />
                        </svg>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</article>
