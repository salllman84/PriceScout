<?php

namespace App\Domain\Content;

use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Support\Collection;

/**
 * Safely renders Markdown editorial content (XSS-escaped) and hydrates embedded
 * [product:slug-here] shortcodes in one batched database query with live PKR offers.
 */
class GuideContentRenderer
{
    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    /**
     * Render sanitized HTML with embedded live price cards for [product:slug] shortcodes.
     */
    public function render(string $markdown): string
    {
        $slugs = $this->extractProductSlugs($markdown);
        $productsBySlug = $this->loadProductsInBatch($slugs);

        $lines = preg_split('/\R/', str_replace(["\r\n", "\r"], "\n", $markdown)) ?: [];
        $htmlParts = [];
        $listItems = [];

        $flushList = function () use (&$listItems, &$htmlParts): void {
            if ($listItems === []) {
                return;
            }
            $htmlParts[] = '<ul class="list-disc pl-6 space-y-1.5 text-slate-700 my-4">'.implode('', $listItems).'</ul>';
            $listItems = [];
        };

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);

            if ($trimmed === '') {
                $flushList();
                continue;
            }

            if (preg_match('/^\[product:([a-zA-Z0-9\-_]+)\]$/', $trimmed, $m) === 1) {
                $flushList();
                $htmlParts[] = $this->renderProductCardHtml($productsBySlug->get($m[1]), $m[1]);
                continue;
            }

            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m) === 1) {
                $flushList();
                $level = strlen($m[1]);
                $text = $this->formatInline($m[2]);
                $classes = match ($level) {
                    1 => 'text-2xl font-extrabold text-slate-900 mt-8 mb-3',
                    2 => 'text-xl font-bold text-slate-900 mt-7 mb-2.5',
                    default => 'text-base sm:text-lg font-bold text-slate-800 mt-5 mb-2',
                };
                $htmlParts[] = "<h{$level} class=\"{$classes}\">{$text}</h{$level}>";
                continue;
            }

            if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m) === 1) {
                $listItems[] = '<li>'.$this->formatInline($m[1]).'</li>';
                continue;
            }

            $flushList();

            // Support inline [product:slug] tokens inside paragraphs too cleanly.
            $paragraphHtml = preg_replace_callback(
                '/\[product:([a-zA-Z0-9\-_]+)\]/',
                fn (array $m): string => $this->renderProductCardHtml($productsBySlug->get($m[1]), $m[1]),
                $this->formatInline($trimmed)
            ) ?? $this->formatInline($trimmed);

            $htmlParts[] = '<p class="text-sm sm:text-base text-slate-700 leading-relaxed my-3">'.$paragraphHtml.'</p>';
        }

        $flushList();

        return implode("\n", $htmlParts);
    }

    /**
     * @return list<string>
     */
    public function extractProductSlugs(string $markdown): array
    {
        if (preg_match_all('/\[product:([a-zA-Z0-9\-_]+)\]/', $markdown, $matches) < 1) {
            return [];
        }

        return array_values(array_unique($matches[1]));
    }

    /**
     * @param  list<string>  $slugs
     * @return Collection<string, Product>
     */
    private function loadProductsInBatch(array $slugs): Collection
    {
        if ($slugs === []) {
            return collect();
        }

        return Product::query()
            ->whereIn('slug', $slugs)
            ->with(['listings' => function ($query): void {
                $this->searchService->scopeActiveListings($query);
                $query->with('store:id,name,slug')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->get()
            ->keyBy('slug');
    }

    private function renderProductCardHtml(?Product $product, string $requestedSlug): string
    {
        if ($product === null || $product->listings->isEmpty()) {
            $safeSlug = e($requestedSlug);

            return "<div class=\"my-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500\">Product reference <code>{$safeSlug}</code> currently has no active store offers.</div>";
        }

        $title = e($product->displayTitle());
        $url = e(route('product.show', $product->slug));
        $cheapest = $product->listings->first();
        $priceText = e($cheapest->formattedNormalizedPricePkr());
        $storeName = e($cheapest->store?->name ?? 'Store');
        $storeCount = $product->listings->pluck('store_id')->unique()->count();
        $storePlural = $storeCount === 1 ? 'store' : 'stores';
        $img = $product->image_url ?: $cheapest->image_url;
        $imgHtml = $img
            ? '<img src="'.e($img).'" alt="'.$title.'" class="w-16 h-16 object-contain rounded-lg bg-slate-50 border border-slate-100 p-1 shrink-0">'
            : '<div class="w-16 h-16 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center text-xs font-bold shrink-0">IMG</div>';

        return <<<HTML
<div class="my-5 rounded-2xl border border-indigo-200/80 bg-indigo-50/40 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 not-prose">
    <div class="flex items-center gap-3.5 min-w-0">
        {$imgHtml}
        <div class="min-w-0">
            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Live PriceCard · {$storeCount} {$storePlural}</div>
            <a href="{$url}" class="block font-bold text-slate-900 hover:text-indigo-700 text-sm sm:text-base truncate">{$title}</a>
            <div class="text-xs text-slate-600 mt-0.5">
                Lowest: <strong class="text-emerald-700">{$priceText}</strong> at {$storeName}
            </div>
        </div>
    </div>
    <a href="{$url}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shrink-0 transition">
        Compare Prices →
    </a>
</div>
HTML;
    }

    /**
     * Strictly escape HTML first, then format safe **bold**, *italic*, `code`, and http(s)/relative links.
     */
    private function formatInline(string $text): string
    {
        $escaped = e($text);

        // [Label](url) — allow only safe http(s):// or /relative links
        $escaped = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            function (array $m): string {
                $label = $m[1];
                $rawHref = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                if (preg_match('/^(https?:\/\/|\/)[^\s"\'<>]+$/i', $rawHref) === 1) {
                    return '<a href="'.e($rawHref).'" class="font-semibold text-indigo-700 hover:underline">'.$label.'</a>';
                }

                return $label;
            },
            $escaped
        ) ?? $escaped;

        $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong class="font-semibold text-slate-900">$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/`([^`]+)`/', '<code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-xs">$1</code>', $escaped) ?? $escaped;

        return $escaped;
    }
}
