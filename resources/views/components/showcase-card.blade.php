@props(['deal'])

@php
    $product = $deal['product'] ?? null;
    $title = $deal['title'] ?? ($product ? $product->displayTitle() : '');
    $category = $deal['category'] ?? $product?->category;
    $variantKey = $deal['variant_key'] ?? $product?->variant_key;
    $ptaLabel = $deal['pta_label'] ?? $product?->ptaLabel();
    $ptaClasses = $deal['pta_classes'] ?? ($product ? $product->ptaBadgeClasses() : 'bg-slate-100 text-slate-700');
    $savingsPkr = (float) ($deal['savings_pkr'] ?? 0);
    $priceDropPkr = (float) ($deal['price_drop_pkr'] ?? ($product ? $product->priceDropAmount() : 0));
    $isFeatured = (bool) ($deal['is_featured'] ?? ($product ? $product->isCurrentlySponsored() : false));
    $rawPath = trim((string) parse_url((string) ($deal['url'] ?? ''), PHP_URL_PATH), '/');
    $compareSlug = $deal['slug'] ?? $product?->slug ?? (str_starts_with($rawPath, 'product/') ? substr($rawPath, 8) : null);
@endphp

<div class="group flex flex-col bg-white rounded-2xl border border-slate-200 hover:border-indigo-300 hover:shadow-sm overflow-hidden transition">
    <a
        href="{{ $deal['url'] }}"
        class="flex-1 flex flex-col"
    >
    <div class="h-36 bg-slate-50 border-b border-slate-100 flex items-center justify-center p-3 overflow-hidden relative">
        @if ($deal['image_url'])
            <img
                src="{{ $deal['image_url'] }}"
                alt="{{ $title }}"
                loading="lazy"
                class="max-h-full max-w-full object-contain group-hover:scale-105 transition"
                onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
            >
        @endif
        <div class="{{ $deal['image_url'] ? 'hidden' : '' }} text-slate-300" aria-hidden="true">
            <x-category-icon :category="$category" class="w-10 h-10" />
        </div>

        <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1">
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $deal['store_count'] >= 2 ? 'bg-indigo-600 text-white' : 'bg-slate-700 text-white' }}">
                {{ $deal['store_count'] }} {{ \Illuminate\Support\Str::plural('store', $deal['store_count']) }}
            </span>
            @if ($isFeatured)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                    Sponsored
                </span>
            @endif
        </span>

        @if ($deal['store_count'] >= 2 && $savingsPkr > 0)
            <span class="absolute top-2.5 right-2.5 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                Save Rs. {{ number_format($savingsPkr, 0) }}
            </span>
        @endif
    </div>

    <div class="p-4 flex-1 flex flex-col justify-between gap-2.5">
        <div>
            <h3 class="text-sm font-semibold text-slate-900 group-hover:text-indigo-700 line-clamp-2 leading-snug">
                {{ $title }}
            </h3>

            @if ($variantKey || $ptaLabel)
                <div class="mt-2 flex flex-wrap items-center gap-1">
                    @if ($variantKey)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                            {{ $variantKey }}
                        </span>
                    @endif
                    @if ($ptaLabel)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $ptaClasses }}">
                            {{ $ptaLabel }}
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-1.5">
                <div class="text-base font-bold text-emerald-700 tabular-nums">
                    Rs. {{ number_format($deal['min_pkr'], 0) }}
                </div>
                @if ($priceDropPkr >= 1)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200 tabular-nums">
                        ↓ Dropped Rs. {{ number_format($priceDropPkr, 0) }}
                    </span>
                @endif
            </div>
            <div class="text-xs text-slate-500 truncate mt-0.5">
                Lowest at {{ $deal['cheapest_store'] }}
            </div>
        </div>
    </div>
    </a>

    @if ($compareSlug)
        <div class="px-3.5 pb-3 pt-0 flex items-center justify-end">
            <button
                type="button"
                data-compare-toggle
                data-compare-slug="{{ $compareSlug }}"
                data-compare-title="{{ $title }}"
                data-compare-image="{{ $deal['image_url'] ?? '' }}"
                aria-pressed="false"
                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition cursor-pointer shrink-0"
            >
                + Compare
            </button>
        </div>
    @endif
</div>
