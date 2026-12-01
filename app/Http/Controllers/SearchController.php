<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use App\Services\SearchQueryParser;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Handles the rich home page, smart natural-language budget search,
 * multi-filter browsing, and price comparison cards.
 */
class SearchController extends Controller
{
    /**
     * Quick-search chips corresponding to real multi-store products in the catalog.
     *
     * @var list<string>
     */
    private const QUICK_SEARCHES = [
        'headset under 5000',
        'Logitech H111',
        '8BitDo Ultimate 2C',
        'Razer DeathAdder',
        'Aula F75',
    ];

    private const PER_PAGE = 12;

    /**
     * Render the production home page with live catalog stats, 9 categories,
     * budget shortcuts, top multi-store deals, and the 8 active stores.
     */
    public function home(): View
    {
        $stores = Store::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'currency']);

        $listingsCount = StoreListing::query()
            ->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
            ->count();

        $productsCount = Product::query()
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->count();

        $multiStoreCount = $this->countMultiStoreProducts();

        // Single GROUP BY query to populate live counts across all 9 categories.
        $categoryCounts = Product::query()
            ->selectRaw('category, COUNT(*) as aggregate')
            ->whereNotNull('category')
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->groupBy('category')
            ->pluck('aggregate', 'category');

        $categories = collect(config('categories.items', []))->map(function (array $meta, string $slug) use ($categoryCounts): array {
            return [
                'slug' => $slug,
                'label' => $meta['label'],
                'count' => (int) ($categoryCounts[$slug] ?? 0),
                'url' => route('search', ['category' => $slug]),
            ];
        })->values()->all();

        $budgetPresets = [
            [
                'label' => 'Headsets under Rs. 5,000',
                'sub' => 'Gaming & office audio',
                'url' => route('search', ['category' => 'headsets', 'max_price' => 5000]),
            ],
            [
                'label' => 'Mice under Rs. 3,000',
                'sub' => 'Wired & wireless picks',
                'url' => route('search', ['category' => 'mice', 'max_price' => 3000]),
            ],
            [
                'label' => 'Keyboards under Rs. 5,000',
                'sub' => 'Mechanical & everyday',
                'url' => route('search', ['category' => 'keyboards', 'max_price' => 5000]),
            ],
            [
                'label' => 'Controllers under Rs. 8,000',
                'sub' => 'PC & console gamepads',
                'url' => route('search', ['category' => 'controllers', 'max_price' => 8000]),
            ],
            [
                'label' => 'All Accessories under Rs. 2,000',
                'sub' => 'Best value across 8 stores',
                'url' => route('search', ['max_price' => 2000]),
            ],
        ];

        $topDeals = $this->fetchTopMultiStoreDeals(8);

        return view('home', [
            'stores' => $stores,
            'quickSearches' => self::QUICK_SEARCHES,
            'hasPriceData' => $listingsCount > 0,
            'stats' => [
                'listings' => $listingsCount,
                'products' => $productsCount,
                'stores' => $stores->count(),
                'multi_store' => $multiStoreCount,
            ],
            'categories' => $categories,
            'budgetPresets' => $budgetPresets,
            'topDeals' => $topDeals,
        ]);
    }

    /**
     * Search and filter grouped products across natural-language budgets,
     * categories, brands, stores, and multi-store comparisons.
     */
    public function search(Request $request, SearchQueryParser $parser): View
    {
        $rawQuery = trim((string) $request->query('q', ''));
        $parsed = $parser->parse($rawQuery);

        $categoryConfig = config('categories.items', []);
        $explicitCategory = trim((string) $request->query('category', ''));
        $category = array_key_exists($explicitCategory, $categoryConfig)
            ? $explicitCategory
            : $parsed['category'];

        $minPrice = $this->parseNumericFilter($request->query('min_price')) ?? $parsed['min_price'];
        $maxPrice = $this->parseNumericFilter($request->query('max_price')) ?? $parsed['max_price'];

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $brand = trim((string) $request->query('brand', '')) ?: null;
        $storeSlug = trim((string) $request->query('store', '')) ?: null;
        $onlyMultiStore = $request->query('multi_store') === '1';

        $sortParam = (string) $request->query('sort', 'price_asc');
        $sort = in_array($sortParam, ['price_asc', 'price_desc', 'stores_desc'], true)
            ? $sortParam
            : 'price_asc';

        $keywords = $parsed['keywords'];

        $stores = Store::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'currency']);

        $brands = Product::query()
            ->whereNotNull('brand')
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $hasPriceData = StoreListing::query()
            ->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
            ->exists();

        $hasAnyCriteria = $keywords !== ''
            || $category !== null
            || $minPrice !== null
            || $maxPrice !== null
            || $brand !== null
            || $storeSlug !== null
            || $onlyMultiStore;

        $activeFilters = $this->buildActiveFilters(
            rawQuery: $rawQuery,
            parsed: $parsed,
            category: $category,
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            brand: $brand,
            storeSlug: $storeSlug,
            onlyMultiStore: $onlyMultiStore,
            sort: $sort,
            stores: $stores,
            categoryConfig: $categoryConfig,
            parser: $parser,
        );

        $removeBudgetUrl = $this->buildUrlWithoutBudget($parsed, $category, $brand, $storeSlug, $onlyMultiStore, $sort);
        $resetUrl = route('search');

        if (! $hasAnyCriteria) {
            return view('search', [
                'query' => $rawQuery,
                'keywords' => '',
                'sort' => $sort,
                'products' => null,
                'categories' => $categoryConfig,
                'brands' => $brands,
                'stores' => $stores,
                'activeCategory' => null,
                'activeMinPrice' => null,
                'activeMaxPrice' => null,
                'activeBrand' => null,
                'activeStore' => null,
                'onlyMultiStore' => false,
                'activeFilters' => [],
                'removeBudgetUrl' => $resetUrl,
                'resetUrl' => $resetUrl,
                'quickSearches' => self::QUICK_SEARCHES,
                'hasPriceData' => $hasPriceData,
            ]);
        }

        $storeCountSubquery = StoreListing::query()
            ->selectRaw('COUNT(DISTINCT store_listings.store_id)')
            ->join('stores', 'stores.id', '=', 'store_listings.store_id')
            ->whereColumn('store_listings.product_id', 'products.id')
            ->where('store_listings.is_active', true)
            ->where('stores.is_active', true);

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
                $listingQuery->with('store:id,name,slug,currency')
                    ->orderBy('normalized_price_pkr', 'asc');
            }]);

        if ($category !== null) {
            $productsQuery->where('category', $category);
        }

        if ($brand !== null) {
            $productsQuery->where('brand', $brand);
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
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Mark cheapest offers and budget matches inside each product card.
        $products->getCollection()->transform(function (Product $product) use ($minPrice, $maxPrice): Product {
            $listings = $product->listings;
            if ($listings->isNotEmpty()) {
                $cardMinPrice = (float) $listings->min('normalized_price_pkr');

                foreach ($listings as $listing) {
                    $price = (float) $listing->normalized_price_pkr;
                    $listing->setAttribute('lowest_price', $price <= $cardMinPrice + 0.001);

                    $matchesMin = $minPrice === null || $price >= $minPrice;
                    $matchesMax = $maxPrice === null || $price <= $maxPrice;
                    $listing->setAttribute('within_budget', $matchesMin && $matchesMax);
                }
            }

            return $product;
        });

        return view('search', [
            'query' => $rawQuery,
            'keywords' => $keywords,
            'sort' => $sort,
            'products' => $products,
            'categories' => $categoryConfig,
            'brands' => $brands,
            'stores' => $stores,
            'activeCategory' => $category,
            'activeMinPrice' => $minPrice,
            'activeMaxPrice' => $maxPrice,
            'activeBrand' => $brand,
            'activeStore' => $storeSlug,
            'onlyMultiStore' => $onlyMultiStore,
            'activeFilters' => $activeFilters,
            'removeBudgetUrl' => $removeBudgetUrl,
            'resetUrl' => $resetUrl,
            'quickSearches' => self::QUICK_SEARCHES,
            'hasPriceData' => $hasPriceData,
        ]);
    }

    /**
     * Fetch top multi-store products (3+ stores) ordered by store count and price spread.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function fetchTopMultiStoreDeals(int $limit)
    {
        $candidates = Product::query()
            ->whereNotNull('model_number')
            ->whereHas('listings', fn (Builder $q) => $this->scopeActiveListings($q))
            ->with(['listings' => function ($q): void {
                $this->scopeActiveListings($q);
                $q->with('store:id,name,slug,currency')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->get()
            ->map(function (Product $product): ?array {
                $listings = $product->listings;
                $storeCount = $listings->pluck('store_id')->unique()->count();
                if ($storeCount < 3) {
                    return null;
                }

                $cheapest = $listings->first();
                $minPrice = (float) $listings->min('normalized_price_pkr');
                $maxPrice = (float) $listings->max('normalized_price_pkr');
                $savings = round($maxPrice - $minPrice, 0);

                if ($savings <= 0 || $cheapest === null) {
                    return null;
                }

                return [
                    'product' => $product,
                    'store_count' => $storeCount,
                    'min_pkr' => $minPrice,
                    'savings_pkr' => $savings,
                    'cheapest_store' => $cheapest->store->name,
                    'image_url' => $product->image_url ?: $cheapest->image_url,
                    'url' => route('search', [
                        'q' => trim(($product->brand ?? '').' '.($product->model_number ?? '')),
                        'multi_store' => '1',
                    ]),
                ];
            })
            ->filter()
            ->sort(function (array $a, array $b): int {
                return [$b['store_count'], $b['savings_pkr']] <=> [$a['store_count'], $a['savings_pkr']];
            })
            ->take($limit)
            ->values();

        return $candidates;
    }

    /**
     * Count products available across 2 or more active stores.
     */
    private function countMultiStoreProducts(): int
    {
        return Product::query()
            ->whereRaw(
                '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1) >= 2'
            )
            ->count();
    }

    /**
     * Apply the shared active-listing + active-store constraint.
     */
    private function scopeActiveListings(BuilderContract $query): void
    {
        $query->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true));
    }

    /**
     * Apply tokenized keyword matching across canonical product columns and active raw titles.
     */
    private function applyKeywordFilter(Builder $productsQuery, string $query): void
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
     * Build removable active filter chips with accurate removal URLs.
     *
     * @param  array<string, mixed>  $parsed
     * @param  array<string, array<string, mixed>>  $categoryConfig
     * @return list<array{label: string, remove_url: string}>
     */
    private function buildActiveFilters(
        string $rawQuery,
        array $parsed,
        ?string $category,
        ?float $minPrice,
        ?float $maxPrice,
        ?string $brand,
        ?string $storeSlug,
        bool $onlyMultiStore,
        string $sort,
        $stores,
        array $categoryConfig,
        SearchQueryParser $parser,
    ): array {
        $filters = [];
        $baseParams = array_filter([
            'q' => $rawQuery !== '' ? $rawQuery : null,
            'category' => $category,
            'min_price' => $minPrice !== null ? (int) round($minPrice) : null,
            'max_price' => $maxPrice !== null ? (int) round($maxPrice) : null,
            'brand' => $brand,
            'store' => $storeSlug,
            'multi_store' => $onlyMultiStore ? '1' : null,
            'sort' => $sort !== 'price_asc' ? $sort : null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($parsed['keywords'] !== '') {
            $params = $baseParams;
            unset($params['q']);
            if ($category === null && $parsed['category'] !== null) {
                $params['category'] = $parsed['category'];
            }
            $filters[] = [
                'label' => 'Keyword: '.$parsed['keywords'],
                'remove_url' => route('search', $params),
            ];
        }

        if ($category !== null && isset($categoryConfig[$category])) {
            $params = $baseParams;
            unset($params['category']);
            if ($parsed['had_category_phrase']) {
                $params['q'] = $parsed['keywords'] !== '' ? $parsed['keywords'] : null;
                if ($params['q'] === null) {
                    unset($params['q']);
                }
            }
            $filters[] = [
                'label' => 'Category: '.$categoryConfig[$category]['label'],
                'remove_url' => route('search', $params),
            ];
        }

        $budgetLabel = $parser->formatBudgetLabel($minPrice, $maxPrice);
        if ($budgetLabel !== null) {
            $filters[] = [
                'label' => 'Budget: '.$budgetLabel,
                'remove_url' => $this->buildUrlWithoutBudget($parsed, $category, $brand, $storeSlug, $onlyMultiStore, $sort),
            ];
        }

        if ($brand !== null) {
            $params = $baseParams;
            unset($params['brand']);
            $filters[] = [
                'label' => 'Brand: '.$brand,
                'remove_url' => route('search', $params),
            ];
        }

        if ($storeSlug !== null) {
            $storeModel = $stores->firstWhere('slug', $storeSlug);
            $params = $baseParams;
            unset($params['store']);
            $filters[] = [
                'label' => 'Store: '.($storeModel?->name ?? $storeSlug),
                'remove_url' => route('search', $params),
            ];
        }

        if ($onlyMultiStore) {
            $params = $baseParams;
            unset($params['multi_store']);
            $filters[] = [
                'label' => 'Compare 2+ stores only',
                'remove_url' => route('search', $params),
            ];
        }

        return $filters;
    }

    /**
     * Build a search URL with budget bounds removed (and any natural-language budget phrase stripped).
     *
     * @param  array<string, mixed>  $parsed
     */
    private function buildUrlWithoutBudget(
        array $parsed,
        ?string $category,
        ?string $brand,
        ?string $storeSlug,
        bool $onlyMultiStore,
        string $sort,
    ): string {
        $q = $parsed['had_budget_phrase']
            ? $parsed['query_without_budget']
            : ($parsed['keywords'] !== '' ? $parsed['keywords'] : $parsed['query_without_budget']);

        $params = array_filter([
            'q' => $q !== '' ? $q : null,
            'category' => ($q === '' || ! $parsed['had_category_phrase']) ? $category : null,
            'brand' => $brand,
            'store' => $storeSlug,
            'multi_store' => $onlyMultiStore ? '1' : null,
            'sort' => $sort !== 'price_asc' ? $sort : null,
        ], fn ($v) => $v !== null && $v !== '');

        return route('search', $params);
    }

    /**
     * Sanitize a numeric query parameter into a positive float or null.
     */
    private function parseNumericFilter(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $cleaned = str_replace([',', ' '], '', (string) $value);
        if (! is_numeric($cleaned)) {
            return null;
        }

        $number = (float) $cleaned;

        return $number > 0 ? $number : null;
    }

    /**
     * Escape SQL LIKE wildcard characters.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
