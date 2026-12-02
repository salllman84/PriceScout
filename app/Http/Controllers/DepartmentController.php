<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Services\CatalogNavigationService;
use App\Services\ProductSearchService;
use App\Services\SearchQueryParser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Handles dedicated parent department pages (/department/{department}) and
 * programmatic SEO budget landing pages (/{department}/under-{budget} and
 * /{department}/{category}/under-{budget}).
 */
class DepartmentController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Quick budget presets per department in PKR.
     *
     * @var array<string, array<int, string>>
     */
    private const DEPARTMENT_BUDGET_PRESETS = [
        'pc-components' => [25000 => '≤ Rs. 25k', 50000 => '≤ Rs. 50k', 100000 => '≤ Rs. 100k'],
        'laptops' => [100000 => '≤ Rs. 100k', 150000 => '≤ Rs. 150k', 250000 => '≤ Rs. 250k'],
        'mobiles' => [50000 => '≤ Rs. 50k', 100000 => '≤ Rs. 100k', 200000 => '≤ Rs. 200k'],
        'tablets' => [50000 => '≤ Rs. 50k', 100000 => '≤ Rs. 100k', 200000 => '≤ Rs. 200k'],
        'accessories' => [2000 => '≤ Rs. 2,000', 5000 => '≤ Rs. 5,000', 10000 => '≤ Rs. 10,000'],
    ];

    public function __construct(
        private readonly ProductSearchService $searchService,
        private readonly CatalogNavigationService $navigationService,
    ) {}

    /**
     * Render a parent department landing page (/department/{department}).
     */
    public function show(Request $request, string $department, SearchQueryParser $parser): View
    {
        return $this->renderDepartment($request, $parser, $department);
    }

    /**
     * Render a programmatic SEO budget landing page for a department (/{department}/under-{budget}).
     */
    public function budgetDepartment(Request $request, string $department, int $budget, SearchQueryParser $parser): View
    {
        return $this->renderDepartment($request, $parser, $department, null, $budget);
    }

    /**
     * Render a programmatic SEO budget landing page for a subcategory (/{department}/{category}/under-{budget}).
     */
    public function budgetCategory(
        Request $request,
        string $department,
        string $category,
        int $budget,
        SearchQueryParser $parser,
    ): View {
        $departmentConfig = config('categories.departments', []);
        abort_unless(array_key_exists($department, $departmentConfig), 404);

        $allowedCategories = $departmentConfig[$department]['categories'] ?? [];
        abort_unless(
            $category !== $department && in_array($category, $allowedCategories, true),
            404
        );

        return $this->renderDepartment($request, $parser, $department, $category, $budget);
    }

    private function renderDepartment(
        Request $request,
        SearchQueryParser $parser,
        string $department,
        ?string $lockedCategory = null,
        ?int $lockedBudget = null,
    ): View {
        $departmentConfig = config('categories.departments', []);
        abort_unless(array_key_exists($department, $departmentConfig), 404);

        if ($lockedBudget !== null) {
            abort_if($lockedBudget < 100 || $lockedBudget > 100_000_000, 404);
        }

        $departmentMeta = $departmentConfig[$department];
        $allowedCategories = $departmentMeta['categories'] ?? [];
        $categoryConfig = config('categories.items', []);

        if ($lockedCategory !== null) {
            $activeCategory = $lockedCategory;
        } else {
            $categoryParam = trim((string) $request->query('category', ''));
            $activeCategory = in_array($categoryParam, $allowedCategories, true)
                ? $categoryParam
                : null;
        }

        $activeBrand = trim((string) $request->query('brand', '')) ?: null;
        $activeStore = trim((string) $request->query('store', '')) ?: null;

        $supportsPta = in_array($department, ['mobiles', 'tablets'], true);
        $ptaParam = trim((string) $request->query('pta_status', ''));
        $activePtaStatus = $supportsPta && in_array($ptaParam, ['pta_approved', 'non_pta', 'jv'], true)
            ? $ptaParam
            : null;

        $minPrice = $this->parseNumericFilter($request->query('min_price'));
        $maxPrice = $lockedBudget !== null
            ? (float) $lockedBudget
            : $this->parseNumericFilter($request->query('max_price'));

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            if ($lockedBudget !== null) {
                $minPrice = null;
            } else {
                [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
            }
        }

        $onlyMultiStore = $request->query('multi_store') === '1';

        $sortParam = (string) $request->query('sort', 'price_asc');
        $sort = in_array($sortParam, ['price_asc', 'price_desc', 'stores_desc'], true)
            ? $sortParam
            : 'price_asc';

        $menuData = collect($this->navigationService->getDepartmentMenuData())
            ->firstWhere('slug', $department);

        $stores = Store::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'currency', 'logo_path']);

        $brands = Product::query()
            ->whereNotNull('brand')
            ->where(function (Builder $q) use ($department, $allowedCategories): void {
                $q->where('department', $department);
                if ($allowedCategories !== []) {
                    $q->orWhereIn('category', $allowedCategories);
                }
            })
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $products = $this->searchService->queryFilteredProducts([
            'department' => $department,
            'category' => $activeCategory,
            'brand' => $activeBrand,
            'storeSlug' => $activeStore,
            'ptaStatus' => $activePtaStatus,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'onlyMultiStore' => $onlyMultiStore,
            'sort' => $sort,
        ], self::PER_PAGE);

        $departmentTotalCount = $menuData['product_count'] ?? $products->total();

        $extraQuery = array_filter([
            'category' => ($lockedBudget !== null && $lockedCategory === null) ? $activeCategory : null,
            'brand' => $activeBrand,
            'store' => $activeStore,
            'pta_status' => $activePtaStatus,
            'min_price' => $minPrice !== null ? (int) round($minPrice) : null,
            'multi_store' => $onlyMultiStore ? '1' : null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($lockedBudget !== null) {
            $canonicalUrl = $lockedCategory !== null
                ? route('budget.category', ['department' => $department, 'category' => $lockedCategory, 'budget' => $lockedBudget])
                : route('budget.department', ['department' => $department, 'budget' => $lockedBudget]);

            $subjectLabel = ($lockedCategory !== null && isset($categoryConfig[$lockedCategory]))
                ? $categoryConfig[$lockedCategory]['label']
                : $departmentMeta['label'];
            $formattedBudget = 'Rs. '.number_format($lockedBudget, 0);

            $h1Title = "Best {$subjectLabel} Under {$formattedBudget} in Pakistan";
            $pageTitle = "{$h1Title} | PriceScout";
            $metaDescription = "Compare ".strtolower($subjectLabel)." under {$formattedBudget} across 12 Pakistani and UK online stores on PriceScout — prices normalized in PKR, sorted lowest to highest.";
            $filterActionUrl = $canonicalUrl;
            $resetUrl = $canonicalUrl;

            $sortUrls = [
                'price_asc' => route($lockedCategory !== null ? 'budget.category' : 'budget.department', array_filter([
                    'department' => $department,
                    'category' => $lockedCategory,
                    'budget' => $lockedBudget,
                    ...$extraQuery,
                    'sort' => 'price_asc',
                ], fn ($v) => $v !== null && $v !== '')),
                'price_desc' => route($lockedCategory !== null ? 'budget.category' : 'budget.department', array_filter([
                    'department' => $department,
                    'category' => $lockedCategory,
                    'budget' => $lockedBudget,
                    ...$extraQuery,
                    'sort' => 'price_desc',
                ], fn ($v) => $v !== null && $v !== '')),
                'stores_desc' => route($lockedCategory !== null ? 'budget.category' : 'budget.department', array_filter([
                    'department' => $department,
                    'category' => $lockedCategory,
                    'budget' => $lockedBudget,
                    ...$extraQuery,
                    'sort' => 'stores_desc',
                ], fn ($v) => $v !== null && $v !== '')),
            ];
        } else {
            $canonicalUrl = route('department.show', array_filter([
                'department' => $department,
                'category' => $activeCategory,
                'brand' => $activeBrand,
            ]));
            $h1Title = $departmentMeta['label'];
            $pageTitle = $departmentMeta['label'].' — Compare Prices Across 12 Stores | PriceScout';
            $metaDescription = "Compare ".strtolower($departmentMeta['label'])." prices across ".number_format($departmentTotalCount)." products from 12 Pakistani and UK online stores — sorted lowest to highest in PKR.";
            $filterActionUrl = route('department.show', ['department' => $department]);
            $resetUrl = $filterActionUrl;

            $baseSortParams = array_merge(['department' => $department], $request->except(['sort', 'page']));
            $sortUrls = [
                'price_asc' => route('department.show', array_merge($baseSortParams, ['sort' => 'price_asc'])),
                'price_desc' => route('department.show', array_merge($baseSortParams, ['sort' => 'price_desc'])),
                'stores_desc' => route('department.show', array_merge($baseSortParams, ['sort' => 'stores_desc'])),
            ];
        }

        $rawBudgetPresets = self::DEPARTMENT_BUDGET_PRESETS[$department] ?? self::DEPARTMENT_BUDGET_PRESETS['accessories'];
        $budgetPresetLinks = [];
        foreach ($rawBudgetPresets as $limit => $label) {
            if ($lockedBudget !== null) {
                $presetParams = array_filter([
                    'department' => $department,
                    'category' => $lockedCategory ?? $activeCategory,
                    'budget' => $limit,
                    'brand' => $activeBrand,
                    'store' => $activeStore,
                    'pta_status' => $activePtaStatus,
                    'multi_store' => $onlyMultiStore ? '1' : null,
                    'sort' => $sort !== 'price_asc' ? $sort : null,
                ], fn ($v) => $v !== null && $v !== '');
                $useCategoryRoute = ($lockedCategory ?? $activeCategory) !== null && ($lockedCategory ?? $activeCategory) !== $department;
                $presetUrl = route($useCategoryRoute ? 'budget.category' : 'budget.department', $presetParams);
            } else {
                $presetUrl = route('department.show', array_filter([
                    'department' => $department,
                    'category' => $activeCategory,
                    'brand' => $activeBrand,
                    'store' => $activeStore,
                    'pta_status' => $activePtaStatus,
                    'multi_store' => $onlyMultiStore ? '1' : null,
                    'sort' => $sort !== 'price_asc' ? $sort : null,
                    'max_price' => $limit,
                ], fn ($v) => $v !== null && $v !== ''));
            }

            $budgetPresetLinks[] = [
                'limit' => $limit,
                'label' => $label,
                'url' => $presetUrl,
            ];
        }

        $activeFilters = $this->buildActiveFilters(
            department: $department,
            activeCategory: $activeCategory,
            activeBrand: $activeBrand,
            activeStore: $activeStore,
            activePtaStatus: $activePtaStatus,
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            onlyMultiStore: $onlyMultiStore,
            sort: $sort,
            stores: $stores,
            categoryConfig: $categoryConfig,
            parser: $parser,
            lockedCategory: $lockedCategory,
            lockedBudget: $lockedBudget,
        );

        $sponsoredProducts = $request->integer('page', 1) <= 1
            ? $this->searchService->fetchActiveSponsored($department, $activeCategory, 3)
            : collect();

        return view('department', [
            'departmentSlug' => $department,
            'departmentLabel' => $departmentMeta['label'],
            'departmentTotalCount' => $departmentTotalCount,
            'navType' => $menuData['type'] ?? 'subcategories',
            'navItems' => $menuData['items'] ?? [],
            'budgetPresets' => $budgetPresetLinks,
            'supportsPta' => $supportsPta,
            'products' => $products,
            'sponsoredProducts' => $sponsoredProducts,
            'brands' => $brands,
            'stores' => $stores,
            'activeCategory' => $activeCategory,
            'lockedCategory' => $lockedCategory,
            'lockedBudget' => $lockedBudget,
            'activeBrand' => $activeBrand,
            'activeStore' => $activeStore,
            'activePtaStatus' => $activePtaStatus,
            'activeMinPrice' => $minPrice,
            'activeMaxPrice' => $maxPrice,
            'onlyMultiStore' => $onlyMultiStore,
            'sort' => $sort,
            'activeFilters' => $activeFilters,
            'pageTitle' => $pageTitle,
            'h1Title' => $h1Title,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => $canonicalUrl,
            'filterActionUrl' => $filterActionUrl,
            'sortUrls' => $sortUrls,
            'resetUrl' => $resetUrl,
        ]);
    }

    /**
     * Build removable active filter chips pointing cleanly back to the department or budget page.
     *
     * @param  array<string, array<string, mixed>>  $categoryConfig
     * @return list<array{label: string, remove_url: string}>
     */
    private function buildActiveFilters(
        string $department,
        ?string $activeCategory,
        ?string $activeBrand,
        ?string $activeStore,
        ?string $activePtaStatus,
        ?float $minPrice,
        ?float $maxPrice,
        bool $onlyMultiStore,
        string $sort,
        $stores,
        array $categoryConfig,
        SearchQueryParser $parser,
        ?string $lockedCategory = null,
        ?int $lockedBudget = null,
    ): array {
        $filters = [];

        $routeUrl = function (array $overrides = []) use (
            $department,
            $activeCategory,
            $activeBrand,
            $activeStore,
            $activePtaStatus,
            $minPrice,
            $maxPrice,
            $onlyMultiStore,
            $sort,
            $lockedCategory,
            $lockedBudget,
        ): string {
            $state = [
                'department' => $department,
                'category' => $activeCategory,
                'brand' => $activeBrand,
                'store' => $activeStore,
                'pta_status' => $activePtaStatus,
                'min_price' => $minPrice !== null ? (int) round($minPrice) : null,
                'max_price' => $maxPrice !== null ? (int) round($maxPrice) : null,
                'multi_store' => $onlyMultiStore ? '1' : null,
                'sort' => $sort !== 'price_asc' ? $sort : null,
                'budget' => $lockedBudget,
            ];

            foreach ($overrides as $k => $v) {
                $state[$k] = $v;
            }

            if ($state['budget'] !== null) {
                $budget = (int) $state['budget'];
                unset($state['budget'], $state['max_price']);
                $cat = $lockedCategory !== null ? ($state['category'] ?? null) : null;
                if ($cat !== null && $cat !== $department) {
                    $params = array_filter(array_merge($state, ['category' => $cat, 'budget' => $budget]), fn ($v) => $v !== null && $v !== '');

                    return route('budget.category', $params);
                }

                $params = array_filter(array_merge($state, ['budget' => $budget]), fn ($v) => $v !== null && $v !== '');

                return route('budget.department', $params);
            }

            unset($state['budget']);
            $params = array_filter($state, fn ($v) => $v !== null && $v !== '');

            return route('department.show', $params);
        };

        if ($activeCategory !== null && isset($categoryConfig[$activeCategory])) {
            $filters[] = [
                'label' => 'Subcategory: '.$categoryConfig[$activeCategory]['label'],
                'remove_url' => $routeUrl(['category' => null]),
            ];
        }

        if ($activeBrand !== null) {
            $filters[] = [
                'label' => 'Brand: '.$activeBrand,
                'remove_url' => $routeUrl(['brand' => null]),
            ];
        }

        $budgetLabel = $parser->formatBudgetLabel($minPrice, $maxPrice);
        if ($budgetLabel !== null) {
            $filters[] = [
                'label' => 'Budget: '.$budgetLabel,
                'remove_url' => $routeUrl(['min_price' => null, 'max_price' => null, 'budget' => null]),
            ];
        }

        if ($activePtaStatus !== null) {
            $ptaLabels = [
                'pta_approved' => 'PTA Approved',
                'non_pta' => 'Non-PTA',
                'jv' => 'JV Locked',
            ];
            $filters[] = [
                'label' => 'PTA: '.($ptaLabels[$activePtaStatus] ?? $activePtaStatus),
                'remove_url' => $routeUrl(['pta_status' => null]),
            ];
        }

        if ($activeStore !== null) {
            $storeModel = $stores->firstWhere('slug', $activeStore);
            $filters[] = [
                'label' => 'Store: '.($storeModel?->name ?? $activeStore),
                'remove_url' => $routeUrl(['store' => null]),
            ];
        }

        if ($onlyMultiStore) {
            $filters[] = [
                'label' => 'Compare 2+ stores only',
                'remove_url' => $routeUrl(['multi_store' => null]),
            ];
        }

        return $filters;
    }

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
