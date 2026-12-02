<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StoreListing;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shared catalog search, filtering, showcase, suggestion, and price-annotation queries.
 */
class ProductSearchService
{
    /**
     * Apply the shared active-listing + active-store constraint.
     */
    public function scopeActiveListings(BuilderContract $query): void
    {
        $query->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true));
    }

    /**
     * Build a reusable scalar subquery returning the number of active stores selling each product.
     */
    public function activeStoreCountSubquery(): Builder
    {
        return StoreListing::query()
            ->selectRaw('COUNT(DISTINCT store_listings.store_id)')
            ->join('stores', 'stores.id', '=', 'store_listings.store_id')
            ->whereColumn('store_listings.product_id', 'products.id')
            ->where('store_listings.is_active', true)
            ->where('stores.is_active', true);
    }

    /**
     * Query paginated canonical products with optional keyword, department, category,
     * brand, store, PTA tier, PKR budget range, multi-store filter, and sort order.
     *
     * @param  array{
     *     keywords?: string,
     *     department?: ?string,
     *     category?: ?string,
     *     brand?: ?string,
     *     storeSlug?: ?string,
     *     ptaStatus?: ?string,
     *     minPrice?: ?float,
     *     maxPrice?: ?float,
     *     onlyMultiStore?: bool,
     *     sort?: string
     * }  $filters
     */
    public function queryFilteredProducts(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $keywords = $filters['keywords'] ?? '';
        $department = $filters['department'] ?? null;
        $category = $filters['category'] ?? null;
        $brand = $filters['brand'] ?? null;
        $storeSlug = $filters['storeSlug'] ?? null;
        $ptaStatus = $filters['ptaStatus'] ?? null;
        $minPrice = $filters['minPrice'] ?? null;
        $maxPrice = $filters['maxPrice'] ?? null;
        $onlyMultiStore = (bool) ($filters['onlyMultiStore'] ?? false);
        $sort = $filters['sort'] ?? 'price_asc';

        $storeCountSubquery = $this->activeStoreCountSubquery();

        $productsQuery = Product::query()
            ->whereHas('listings', function (Builder $listingQuery) use ($minPrice, $maxPrice, $storeSlug): void {
                $this->scopeActiveListings($listingQuery);

                if ($minPrice !== null) {
                    $listingQuery->where('normalized_price_pkr', '>=', $minPrice);
                }

                if ($maxPrice !== null) {
                    $listingQuery->where('normalized_price_pkr', '<=', $maxPrice);
                }

                if ($storeSlug !== null) {
                    $listingQuery->whereHas('store', fn (Builder $s) => $s->where('is_active', true)->where('slug', $storeSlug));
                }
            })
            ->withMin(['listings as min_price_pkr' => fn (Builder $q) => $this->scopeActiveListings($q)], 'normalized_price_pkr')
            ->with(['listings' => function ($listingQuery): void {
                $this->scopeActiveListings($listingQuery);
                $listingQuery->with('store:id,name,slug,currency,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }]);

        if ($department !== null) {
            $deptCategories = config("categories.departments.{$department}.categories", []);
            $productsQuery->where(function (Builder $q) use ($department, $deptCategories): void {
                $q->where('department', $department);
                if ($deptCategories !== []) {
                    $q->orWhereIn('category', $deptCategories);
                }
            });
        }

        if ($category !== null) {
            $productsQuery->where('category', $category);
        }

        if ($brand !== null) {
            $productsQuery->where('brand', $brand);
        }

        if ($ptaStatus !== null) {
            $productsQuery->where('pta_status', $ptaStatus);
        }

        if ($onlyMultiStore) {
            $productsQuery->whereRaw(
                '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1) >= 2'
            );
        }

        if ($keywords !== '') {
            $this->applyKeywordFilter($productsQuery, $keywords);
        }

        if ($sort === 'stores_desc') {
            $productsQuery->orderByDesc($storeCountSubquery)->orderBy('min_price_pkr', 'asc');
        } elseif ($sort === 'price_desc') {
            $productsQuery->orderBy('min_price_pkr', 'desc');
        } else {
            $productsQuery->orderBy('min_price_pkr', 'asc');
        }

        $products = $productsQuery
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $this->annotateOfferPrices($products->getCollection(), $minPrice, $maxPrice);

        return $products;
    }

    /**
     * Mark cheapest offer(s) and budget match state on each product's active listings.
     *
     * @param  iterable<int, Product>  $products
     */
    public function annotateOfferPrices(iterable $products, ?float $minPrice = null, ?float $maxPrice = null): void
    {
        foreach ($products as $product) {
            $listings = $product->listings;
            if ($listings->isEmpty()) {
                continue;
            }

            $cardMinPrice = (float) $listings->min('normalized_price_pkr');

            foreach ($listings as $listing) {
                $price = (float) $listing->normalized_price_pkr;
                $listing->setAttribute('lowest_price', $price <= $cardMinPrice + 0.001);

                $matchesMin = $minPrice === null || $price >= $minPrice;
                $matchesMax = $maxPrice === null || $price <= $maxPrice;
                $listing->setAttribute('within_budget', $matchesMin && $matchesMax);
            }
        }
    }

    /**
     * Fetch up to $limit showcase cards for one department, prioritizing 2+ store
     * comparisons, valid product images, and larger savings spreads.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function fetchDepartmentShowcase(string $department, int $limit = 8): Collection
    {
        $deptCategories = config("categories.departments.{$department}.categories", []);

        $storeCountExpr = '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';
        $minPriceExpr = '(SELECT MIN(sl.normalized_price_pkr) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';
        $maxPriceExpr = '(SELECT MAX(sl.normalized_price_pkr) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';

        return Product::query()
            ->select('products.*')
            ->selectRaw("{$storeCountExpr} as active_store_count")
            ->selectRaw("({$maxPriceExpr} - {$minPriceExpr}) as price_spread")
            ->where(function (Builder $q) use ($department, $deptCategories): void {
                $q->where('department', $department);
                if ($deptCategories !== []) {
                    $q->orWhereIn('category', $deptCategories);
                }
            })
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->with(['listings' => function ($q): void {
                $this->scopeActiveListings($q);
                $q->with('store:id,name,slug,currency,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->orderByRaw(
                'CASE WHEN products.is_featured = 1 AND (products.sponsored_starts_at IS NULL OR products.sponsored_starts_at <= ?) AND (products.sponsored_ends_at IS NULL OR products.sponsored_ends_at >= ?) THEN 0 ELSE 1 END ASC',
                [now(), now()]
            )
            ->orderByDesc('products.sponsored_priority')
            ->orderByRaw("CASE WHEN {$storeCountExpr} >= 2 THEN 0 ELSE 1 END ASC")
            ->orderByRaw("CASE WHEN COALESCE(products.image_url, '') <> '' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('active_store_count')
            ->orderByDesc('price_spread')
            ->orderBy('products.id', 'asc')
            ->limit($limit)
            ->get()
            ->map(function (Product $product): ?array {
                $listings = $product->listings;
                $cheapest = $listings->first();
                if ($cheapest === null) {
                    return null;
                }

                $storeCount = $listings->pluck('store_id')->unique()->count();
                $minPrice = (float) $listings->min('normalized_price_pkr');
                $maxPrice = (float) $listings->max('normalized_price_pkr');

                return [
                    'product' => $product,
                    'is_featured' => $product->isCurrentlySponsored(),
                    'store_count' => $storeCount,
                    'min_pkr' => $minPrice,
                    'savings_pkr' => max(0, round($maxPrice - $minPrice, 0)),
                    'price_drop_pkr' => $product->priceDropAmount(),
                    'cheapest_store' => $cheapest->store->name,
                    'image_url' => $product->image_url ?: $cheapest->image_url,
                    'url' => route('product.show', $product->slug),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Fetch top autocomplete suggestions matching a user query string.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function fetchSuggestions(string $query, int $limit = 6): Collection
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
        if (mb_strlen($clean, 'UTF-8') < 2) {
            return collect();
        }

        $storeCountExpr = '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';

        $productsQuery = Product::query()
            ->select('products.*')
            ->selectRaw("{$storeCountExpr} as active_store_count")
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->with(['listings' => function ($q): void {
                $this->scopeActiveListings($q);
                $q->orderBy('normalized_price_pkr', 'asc');
            }]);

        $this->applyKeywordFilter($productsQuery, $clean);

        $likePrefix = $this->escapeLike($clean).'%';
        $likeAny = '%'.$this->escapeLike($clean).'%';

        $products = $productsQuery
            ->orderByRaw('CASE WHEN normalized_title LIKE ? OR model_number LIKE ? THEN 0 WHEN normalized_title LIKE ? THEN 1 ELSE 2 END ASC', [$likePrefix, $likePrefix, $likeAny])
            ->orderByDesc('active_store_count')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        $departments = config('categories.departments', []);

        return $products->map(function (Product $product) use ($departments): ?array {
            $cheapest = $product->listings->first();
            if ($cheapest === null) {
                return null;
            }

            $dept = $product->department
                ?? ($product->category ? config("categories.items.{$product->category}.department") : null);

            return [
                'title' => $product->displayTitle(),
                'slug' => $product->slug,
                'url' => route('product.show', $product->slug),
                'department' => $dept,
                'department_label' => $dept && isset($departments[$dept]['label']) ? $departments[$dept]['label'] : 'Tech',
                'variant_key' => $product->variant_key,
                'pta_label' => $product->ptaLabel(),
                'lowest_price_pkr' => (float) $cheapest->normalized_price_pkr,
                'formatted_price' => $cheapest->formattedNormalizedPricePkr(),
                'store_count' => $product->listings->pluck('store_id')->unique()->count(),
                'image_url' => $product->image_url ?: $cheapest->image_url,
            ];
        })->filter()->values();
    }

    /**
     * Count active listings across active stores.
     */
    public function countListings(): int
    {
        return StoreListing::query()
            ->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
            ->count();
    }

    /**
     * Count distinct products with at least one active listing.
     */
    public function countProducts(): int
    {
        return Product::query()
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->count();
    }

    /**
     * Count products available across 2 or more active stores.
     */
    public function countMultiStoreProducts(): int
    {
        return Product::query()
            ->whereRaw(
                '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1) >= 2'
            )
            ->count();
    }

    /**
     * Apply tokenized keyword matching across canonical product columns and active raw titles.
     */
    public function applyKeywordFilter(Builder $productsQuery, string $query): void
    {
        $tokens = array_slice(
            array_values(array_filter(preg_split('/\s+/u', $query) ?: [])),
            0,
            12
        );

        foreach ($tokens as $token) {
            $like = '%'.$this->escapeLike($token).'%';
            $compact = str_replace('-', '', $token);
            $compactLike = '%'.$this->escapeLike($compact).'%';

            $productsQuery->where(function (Builder $sub) use ($like, $compactLike): void {
                $sub->where('normalized_title', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('model_number', 'like', $like)
                    ->orWhere('model_number', 'like', $compactLike)
                    ->orWhereHas('listings', function (Builder $listingQuery) use ($like): void {
                        $this->scopeActiveListings($listingQuery);
                        $listingQuery->where('raw_title', 'like', $like);
                    });
            });
        }
    }

    /**
     * Count active products that have a verified PKR price drop.
     */
    public function countActivePriceDrops(): int
    {
        return Product::query()
            ->whereNotNull('price_dropped_at')
            ->whereNotNull('current_min_price_pkr')
            ->whereNotNull('previous_min_price_pkr')
            ->whereRaw('(previous_min_price_pkr - current_min_price_pkr) >= 1')
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->count();
    }

    /**
     * Fetch active scheduled Sponsored Deal products optionally scoped by department and category.
     *
     * @return Collection<int, Product>
     */
    public function fetchActiveSponsored(
        ?string $department = null,
        ?string $category = null,
        int $limit = 3,
        ?string $keywords = null,
    ): Collection {
        $query = Product::query()
            ->currentlySponsored()
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->with(['listings' => function ($listingQuery): void {
                $this->scopeActiveListings($listingQuery);
                $listingQuery->with('store:id,name,slug,currency,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->orderByDesc('sponsored_priority')
            ->orderByDesc('id')
            ->limit($limit);

        if ($department !== null && $department !== '') {
            $this->applyDepartmentScope($query, $department);
        }

        if ($category !== null && $category !== '') {
            $query->where('category', $category);
        }

        if ($keywords !== null && trim($keywords) !== '') {
            $this->applyKeywordFilter($query, $keywords);
        }

        $sponsored = $query->get();
        $this->annotateOfferPrices($sponsored);

        return $sponsored;
    }

    /**
     * Fetch paginated recent price drops, falling back to top multi-store savings when no drops exist yet.
     *
     * @return array{
     *     products: LengthAwarePaginator,
     *     is_fallback_savings: bool,
     *     total_price_drops: int
     * }
     */
    public function fetchDeals(?string $department = null, int $perPage = 15): array
    {
        $totalPriceDrops = $this->countActivePriceDrops();

        $dropsQuery = Product::query()
            ->whereNotNull('price_dropped_at')
            ->whereNotNull('current_min_price_pkr')
            ->whereNotNull('previous_min_price_pkr')
            ->whereRaw('(previous_min_price_pkr - current_min_price_pkr) >= 1')
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->with(['listings' => function ($listingQuery): void {
                $this->scopeActiveListings($listingQuery);
                $listingQuery->with('store:id,name,slug,currency,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->orderByDesc('price_dropped_at')
            ->orderByRaw('(previous_min_price_pkr - current_min_price_pkr) DESC')
            ->orderBy('id', 'asc');

        $this->applyDepartmentScope($dropsQuery, $department);

        $dropsPaginator = $dropsQuery->paginate($perPage)->withQueryString();
        if ($dropsPaginator->total() > 0) {
            $this->annotateOfferPrices($dropsPaginator->getCollection());
            app(\App\Domain\Pricing\PriceIntelligenceService::class)
                ->attachDealScores($dropsPaginator->getCollection());

            return [
                'products' => $dropsPaginator,
                'is_fallback_savings' => false,
                'total_price_drops' => $totalPriceDrops,
            ];
        }

        // Fallback when no price drops have been detected between scrapes yet: top multi-store gaps.
        $storeCountExpr = '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';
        $minPriceExpr = '(SELECT MIN(sl.normalized_price_pkr) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';
        $maxPriceExpr = '(SELECT MAX(sl.normalized_price_pkr) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';

        $fallbackQuery = Product::query()
            ->select('products.*')
            ->selectRaw("{$storeCountExpr} as active_store_count")
            ->selectRaw("({$maxPriceExpr} - {$minPriceExpr}) as price_spread")
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->whereRaw("{$storeCountExpr} >= 2")
            ->whereRaw("({$maxPriceExpr} - {$minPriceExpr}) >= 1")
            ->with(['listings' => function ($listingQuery): void {
                $this->scopeActiveListings($listingQuery);
                $listingQuery->with('store:id,name,slug,currency,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->orderByDesc('price_spread')
            ->orderByDesc('active_store_count')
            ->orderBy('products.id', 'asc');

        $this->applyDepartmentScope($fallbackQuery, $department);

        $fallbackPaginator = $fallbackQuery->paginate($perPage)->withQueryString();
        $this->annotateOfferPrices($fallbackPaginator->getCollection());
        app(\App\Domain\Pricing\PriceIntelligenceService::class)
            ->attachDealScores($fallbackPaginator->getCollection());

        return [
            'products' => $fallbackPaginator,
            'is_fallback_savings' => true,
            'total_price_drops' => $totalPriceDrops,
        ];
    }

    /**
     * Scope a Product query to a given department slug (including mapped categories).
     */
    private function applyDepartmentScope(Builder $query, ?string $department): void
    {
        if ($department === null || $department === '') {
            return;
        }

        $deptCategories = config("categories.departments.{$department}.categories", []);
        $query->where(function (Builder $q) use ($department, $deptCategories): void {
            $q->where('department', $department);
            if ($deptCategories !== []) {
                $q->orWhereIn('category', $deptCategories);
            }
        });
    }

    /**
     * Escape SQL LIKE wildcard characters.
     */
    public function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
