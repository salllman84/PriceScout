<?php

namespace App\Domain\Compare;

use App\Domain\Monetization\BotClickFilter;
use App\Domain\Pricing\PriceIntelligenceService;
use App\Models\ComparisonLog;
use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Support\Collection;

/**
 * Loads side-by-side comparison matrices for 2-4 products with price gaps,
 * normalized tech specs, PriceIntelligence badges, and non-bot pair telemetry.
 */
class ProductComparisonService
{
    public const MAX_COMPARE_PRODUCTS = 4;

    public function __construct(
        private readonly ProductSearchService $searchService,
        private readonly PriceIntelligenceService $priceIntelligence,
        private readonly BotClickFilter $botClickFilter,
    ) {}

    /**
     * Hydrate up to 4 active products preserving the caller's requested slug order.
     *
     * @param  list<string>  $slugs
     * @return Collection<int, array<string, mixed>>
     */
    public function hydrateProducts(array $slugs): Collection
    {
        $cleanSlugs = array_values(array_unique(array_filter(array_map(
            fn (string $s): string => trim($s),
            $slugs
        ))));

        $cleanSlugs = array_slice($cleanSlugs, 0, self::MAX_COMPARE_PRODUCTS);
        if ($cleanSlugs === []) {
            return collect();
        }

        $productsBySlug = Product::query()
            ->whereIn('slug', $cleanSlugs)
            ->whereHas('listings', fn ($q) => $this->searchService->scopeActiveListings($q))
            ->with(['listings' => function ($query): void {
                $this->searchService->scopeActiveListings($query);
                $query->with('store:id,name,slug,currency,logo_path,is_verified_partner')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->get()
            ->keyBy('slug');

        $ordered = [];
        foreach ($cleanSlugs as $slug) {
            $product = $productsBySlug->get($slug);
            if ($product === null || $product->listings->isEmpty()) {
                continue;
            }

            $listings = $product->listings;
            $cheapest = $listings->first();
            $minPrice = (float) $listings->min('normalized_price_pkr');
            $maxPrice = (float) $listings->max('normalized_price_pkr');
            $storeCount = $listings->pluck('store_id')->unique()->count();
            $intel = $this->priceIntelligence->analyze($product, $minPrice, $maxPrice);

            $deptLabel = $product->department
                ? (config("categories.departments.{$product->department}.label") ?? ucfirst($product->department))
                : 'Tech';
            $catLabel = $product->category
                ? (config("categories.items.{$product->category}.label") ?? ucfirst($product->category))
                : 'General';

            $ordered[] = [
                'product' => $product,
                'title' => $product->displayTitle(),
                'slug' => $product->slug,
                'image_url' => $product->image_url ?: $cheapest->image_url,
                'cheapest' => $cheapest,
                'min_price_pkr' => $minPrice,
                'max_price_pkr' => $maxPrice,
                'spread_pkr' => max(0.0, round($maxPrice - $minPrice, 0)),
                'store_count' => $storeCount,
                'intel' => $intel,
                'specs' => [
                    'brand' => $product->brand ?: '—',
                    'model' => $product->model_number ?: '—',
                    'department' => $deptLabel,
                    'category' => $catLabel,
                    'variant' => $product->variant_key ?: 'Standard',
                    'pta_status' => $product->ptaLabel() ?: 'N/A',
                ],
                'is_cheapest_overall' => false,
            ];
        }

        if ($ordered !== []) {
            $globalMin = min(array_column($ordered, 'min_price_pkr'));
            foreach ($ordered as &$entry) {
                $entry['is_cheapest_overall'] = $entry['min_price_pkr'] <= $globalMin + 0.01;
            }
            unset($entry);
        }

        return collect($ordered);
    }

    /**
     * Log canonical pairwise comparison events while skipping crawler/bot User-Agents.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     */
    public function logComparison(Collection $items, ?string $userAgent): void
    {
        if ($items->count() < 2 || $this->botClickFilter->isBotUserAgent($userAgent)) {
            return;
        }

        $slugs = $items->pluck('slug')->values()->all();
        $rows = [];
        $now = now();

        for ($i = 0; $i < count($slugs); $i++) {
            for ($j = $i + 1; $j < count($slugs); $j++) {
                $pair = [(string) $slugs[$i], (string) $slugs[$j]];
                sort($pair, SORT_STRING);

                $rows[] = [
                    'slug_a' => $pair[0],
                    'slug_b' => $pair[1],
                    'created_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            ComparisonLog::query()->insert($rows);
        }
    }
}
