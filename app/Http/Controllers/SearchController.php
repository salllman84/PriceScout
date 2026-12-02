<?php

namespace App\Http\Controllers;

use App\Domain\Monetization\BotClickFilter;
use App\Domain\Search\SearchSynonymService;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Store;
use App\Services\CatalogNavigationService;
use App\Services\ProductSearchService;
use App\Services\SearchQueryParser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Handles the production multi-department home page and smart natural-language search.
 */
class SearchController extends Controller
{
    /**
     * Multi-department quick-search chips matching real live products & budgets.
     *
     * @var list<string>
     */
    private const QUICK_SEARCHES = [
        'headset under 5000',
        'RTX 4060',
        'iPhone 16',
        'MacBook Air',
        'Logitech H111',
    ];

    private const PER_PAGE = 12;

    public function __construct(
        private readonly ProductSearchService $searchService,
        private readonly CatalogNavigationService $navigationService,
        private readonly SearchSynonymService $synonymService,
        private readonly BotClickFilter $botClickFilter,
    ) {}

    /**
     * Render the production home page with hero search, 1-row cross-department
     * budget strip, 5 parent category showcases (8 products each), and 12 active stores.
     */
    public function home(): View
    {
        $payload = Cache::remember(
            CatalogNavigationService::CACHE_KEY_HOME,
            now()->addMinutes(CatalogNavigationService::CACHE_TTL_MINUTES),
            function (): array {
                $stores = Store::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->get(['id', 'name', 'slug', 'currency', 'logo_path'])
                    ->map(fn (Store $store): array => [
                        'name' => $store->name,
                        'slug' => $store->slug,
                        'currency' => $store->currency,
                        'logo_url' => $store->logoUrl(),
                        'monogram' => $store->monogram(),
                        'monogram_classes' => $store->monogramColorClasses(),
                    ])
                    ->all();

                $listingsCount = $this->searchService->countListings();
                $productsCount = $this->searchService->countProducts();
                $multiStoreCount = $this->searchService->countMultiStoreProducts();
                $priceDropsCount = $this->searchService->countActivePriceDrops();

                $budgetPresets = [
                    [
                        'label' => 'Mobiles under Rs. 50,000',
                        'sub' => 'Budget & mid-range phones',
                        'url' => route('budget.department', ['department' => 'mobiles', 'budget' => 50000]),
                    ],
                    [
                        'label' => 'Laptops under Rs. 150,000',
                        'sub' => 'Work, study & everyday',
                        'url' => route('budget.department', ['department' => 'laptops', 'budget' => 150000]),
                    ],
                    [
                        'label' => 'GPUs under Rs. 100,000',
                        'sub' => 'RTX & Radeon cards',
                        'url' => route('budget.category', ['department' => 'pc-components', 'category' => 'gpus', 'budget' => 100000]),
                    ],
                    [
                        'label' => 'Headsets under Rs. 5,000',
                        'sub' => 'Gaming & office audio',
                        'url' => route('budget.category', ['department' => 'accessories', 'category' => 'headsets', 'budget' => 5000]),
                    ],
                    [
                        'label' => 'Mice under Rs. 3,000',
                        'sub' => 'Wired & wireless picks',
                        'url' => route('budget.category', ['department' => 'accessories', 'category' => 'mice', 'budget' => 3000]),
                    ],
                ];

                $departments = collect($this->navigationService->getDepartmentMenuData())
                    ->map(function (array $dept): array {
                        $dept['products'] = $this->searchService->fetchDepartmentShowcase($dept['slug'], 8)
                            ->map(function (array $deal): array {
                                /** @var Product $product */
                                $product = $deal['product'];

                                return [
                                    'title' => $product->displayTitle(),
                                    'category' => $product->category,
                                    'is_featured' => $product->isCurrentlySponsored(),
                                    'variant_key' => $product->variant_key,
                                    'pta_label' => $product->ptaLabel(),
                                    'pta_classes' => $product->ptaBadgeClasses(),
                                    'store_count' => $deal['store_count'],
                                    'min_pkr' => $deal['min_pkr'],
                                    'savings_pkr' => $deal['savings_pkr'],
                                    'price_drop_pkr' => $deal['price_drop_pkr'] ?? $product->priceDropAmount(),
                                    'cheapest_store' => $deal['cheapest_store'],
                                    'image_url' => $deal['image_url'],
                                    'url' => $deal['url'],
                                ];
                            })
                            ->all();

                        return $dept;
                    })
                    ->all();

                return [
                    'stores' => $stores,
                    'quickSearches' => self::QUICK_SEARCHES,
                    'hasPriceData' => $listingsCount > 0,
                    'stats' => [
                        'listings' => $listingsCount,
                        'products' => $productsCount,
                        'stores' => count($stores),
                        'multi_store' => $multiStoreCount,
                        'price_drops' => $priceDropsCount,
                    ],
                    'budgetPresets' => $budgetPresets,
                    'departments' => $departments,
                ];
            }
        );

        return view('home', $payload);
    }

    /**
     * Search and filter grouped products across natural-language budgets,
     * departments, categories, brands, PTA tiers, stores, and multi-store comparisons.
     */
    public function search(Request $request, SearchQueryParser $parser): View
    {
        $rawQuery = trim((string) $request->query('q', ''));
        $expandedQuery = $this->synonymService->expand($rawQuery);
        $parsed = $parser->parse($expandedQuery);

        $departmentConfig = config('categories.departments', []);
        $categoryConfig = config('categories.items', []);

        $explicitDepartment = trim((string) $request->query('department', ''));
        $department = array_key_exists($explicitDepartment, $departmentConfig)
            ? $explicitDepartment
            : null;

        $explicitCategory = trim((string) $request->query('category', ''));
        $category = array_key_exists($explicitCategory, $categoryConfig)
            ? $explicitCategory
            : $parsed['category'];

        if ($category !== null && $department === null) {
            $department = $categoryConfig[$category]['department'] ?? null;
        }

        $ptaParam = trim((string) $request->query('pta_status', ''));
        $ptaStatus = in_array($ptaParam, ['pta_approved', 'non_pta', 'jv'], true)
            ? $ptaParam
            : null;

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
            ->get(['id', 'name', 'slug', 'currency', 'logo_path']);

        $brands = Product::query()
            ->whereNotNull('brand')
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $hasPriceData = $this->searchService->countListings() > 0;

        $hasAnyCriteria = $keywords !== ''
            || $department !== null
            || $category !== null
            || $minPrice !== null
            || $maxPrice !== null
            || $brand !== null
            || $storeSlug !== null
            || $ptaStatus !== null
            || $onlyMultiStore;

        $activeFilters = $this->buildActiveFilters(
            rawQuery: $rawQuery,
            parsed: $parsed,
            department: $department,
            category: $category,
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            brand: $brand,
            storeSlug: $storeSlug,
            ptaStatus: $ptaStatus,
            onlyMultiStore: $onlyMultiStore,
            sort: $sort,
            stores: $stores,
            departmentConfig: $departmentConfig,
            categoryConfig: $categoryConfig,
            parser: $parser,
        );

        $removeBudgetUrl = $this->buildUrlWithoutBudget($parsed, $department, $category, $brand, $storeSlug, $ptaStatus, $onlyMultiStore, $sort);
        $resetUrl = route('search');

        if (! $hasAnyCriteria) {
            return view('search', [
                'query' => $rawQuery,
                'keywords' => '',
                'sort' => $sort,
                'products' => null,
                'departments' => $departmentConfig,
                'categories' => $categoryConfig,
                'brands' => $brands,
                'stores' => $stores,
                'activeDepartment' => null,
                'activeCategory' => null,
                'activeMinPrice' => null,
                'activeMaxPrice' => null,
                'activeBrand' => null,
                'activeStore' => null,
                'activePtaStatus' => null,
                'onlyMultiStore' => false,
                'activeFilters' => [],
                'removeBudgetUrl' => $resetUrl,
                'resetUrl' => $resetUrl,
                'quickSearches' => self::QUICK_SEARCHES,
                'hasPriceData' => $hasPriceData,
            ]);
        }

        $products = $this->searchService->queryFilteredProducts([
            'keywords' => $keywords,
            'department' => $department,
            'category' => $category,
            'brand' => $brand,
            'storeSlug' => $storeSlug,
            'ptaStatus' => $ptaStatus,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'onlyMultiStore' => $onlyMultiStore,
            'sort' => $sort,
        ], self::PER_PAGE);

        if (
            $rawQuery !== ''
            && $request->integer('page', 1) <= 1
            && ! $this->botClickFilter->isBotUserAgent($request->userAgent())
        ) {
            $normalizedQuery = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $rawQuery) ?? $rawQuery), 'UTF-8');

            SearchLog::query()->create([
                'query' => Str::limit($rawQuery, 255, ''),
                'normalized_query' => Str::limit($normalizedQuery, 255, ''),
                'results_count' => (int) $products->total(),
                'department_slug' => $department,
                'budget_max' => $maxPrice !== null ? (int) round($maxPrice) : null,
                'created_at' => now(),
            ]);
        }

        $sponsoredProducts = $request->integer('page', 1) <= 1 && $products->total() > 0
            ? $this->searchService->fetchActiveSponsored($department, $category, 2, $keywords)
            : collect();

        return view('search', [
            'query' => $rawQuery,
            'keywords' => $keywords,
            'sort' => $sort,
            'products' => $products,
            'sponsoredProducts' => $sponsoredProducts,
            'departments' => $departmentConfig,
            'categories' => $categoryConfig,
            'brands' => $brands,
            'stores' => $stores,
            'activeDepartment' => $department,
            'activeCategory' => $category,
            'activeMinPrice' => $minPrice,
            'activeMaxPrice' => $maxPrice,
            'activeBrand' => $brand,
            'activeStore' => $storeSlug,
            'activePtaStatus' => $ptaStatus,
            'onlyMultiStore' => $onlyMultiStore,
            'activeFilters' => $activeFilters,
            'removeBudgetUrl' => $removeBudgetUrl,
            'resetUrl' => $resetUrl,
            'quickSearches' => self::QUICK_SEARCHES,
            'hasPriceData' => $hasPriceData,
        ]);
    }

    /**
     * Build removable active filter chips with accurate removal URLs.
     *
     * @param  array<string, mixed>  $parsed
     * @param  array<string, array<string, mixed>>  $departmentConfig
     * @param  array<string, array<string, mixed>>  $categoryConfig
     * @return list<array{label: string, remove_url: string}>
     */
    private function buildActiveFilters(
        string $rawQuery,
        array $parsed,
        ?string $department,
        ?string $category,
        ?float $minPrice,
        ?float $maxPrice,
        ?string $brand,
        ?string $storeSlug,
        ?string $ptaStatus,
        bool $onlyMultiStore,
        string $sort,
        $stores,
        array $departmentConfig,
        array $categoryConfig,
        SearchQueryParser $parser,
    ): array {
        $filters = [];
        $baseParams = array_filter([
            'q' => $rawQuery !== '' ? $rawQuery : null,
            'department' => $department,
            'category' => $category,
            'min_price' => $minPrice !== null ? (int) round($minPrice) : null,
            'max_price' => $maxPrice !== null ? (int) round($maxPrice) : null,
            'brand' => $brand,
            'store' => $storeSlug,
            'pta_status' => $ptaStatus,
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

        if ($department !== null && isset($departmentConfig[$department])) {
            $params = $baseParams;
            unset($params['department']);
            if ($category !== null && ($categoryConfig[$category]['department'] ?? null) === $department) {
                unset($params['category']);
            }
            $filters[] = [
                'label' => 'Department: '.$departmentConfig[$department]['label'],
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
                'remove_url' => $this->buildUrlWithoutBudget($parsed, $department, $category, $brand, $storeSlug, $ptaStatus, $onlyMultiStore, $sort),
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

        if ($ptaStatus !== null) {
            $ptaLabels = [
                'pta_approved' => 'PTA Approved',
                'non_pta' => 'Non-PTA',
                'jv' => 'JV Locked',
            ];
            $params = $baseParams;
            unset($params['pta_status']);
            $filters[] = [
                'label' => 'PTA: '.($ptaLabels[$ptaStatus] ?? $ptaStatus),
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
     * Build a search URL with budget bounds removed.
     *
     * @param  array<string, mixed>  $parsed
     */
    private function buildUrlWithoutBudget(
        array $parsed,
        ?string $department,
        ?string $category,
        ?string $brand,
        ?string $storeSlug,
        ?string $ptaStatus,
        bool $onlyMultiStore,
        string $sort,
    ): string {
        $q = $parsed['had_budget_phrase']
            ? $parsed['query_without_budget']
            : ($parsed['keywords'] !== '' ? $parsed['keywords'] : $parsed['query_without_budget']);

        $params = array_filter([
            'q' => $q !== '' ? $q : null,
            'department' => $department,
            'category' => ($q === '' || ! $parsed['had_category_phrase']) ? $category : null,
            'brand' => $brand,
            'store' => $storeSlug,
            'pta_status' => $ptaStatus,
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
}
