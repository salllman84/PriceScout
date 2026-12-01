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
 * Handles dedicated parent department pages (/department/{department}) with
 * subcategory or brand bars, department-tuned budget presets, PTA status filters,
 * and 15-per-page product comparison listings.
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
     * Render a parent category landing page with filters and paginated product comparisons.
     */
    public function show(Request $request, string $department, SearchQueryParser $parser): View
    {
        $departmentConfig = config('categories.departments', []);
        abort_unless(array_key_exists($department, $departmentConfig), 404);

        $departmentMeta = $departmentConfig[$department];
        $allowedCategories = $departmentMeta['categories'] ?? [];
        $categoryConfig = config('categories.items', []);

        $categoryParam = trim((string) $request->query('category', ''));
        $activeCategory = in_array($categoryParam, $allowedCategories, true)
            ? $categoryParam
            : null;

        $activeBrand = trim((string) $request->query('brand', '')) ?: null;
        $activeStore = trim((string) $request->query('store', '')) ?: null;

        $supportsPta = in_array($department, ['mobiles', 'tablets'], true);
        $ptaParam = trim((string) $request->query('pta_status', ''));
        $activePtaStatus = $supportsPta && in_array($ptaParam, ['pta_approved', 'non_pta', 'jv'], true)
            ? $ptaParam
            : null;

        $minPrice = $this->parseNumericFilter($request->query('min_price'));
        $maxPrice = $this->parseNumericFilter($request->query('max_price'));
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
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
        );

        return view('department', [
            'departmentSlug' => $department,
            'departmentLabel' => $departmentMeta['label'],
            'departmentTotalCount' => $menuData['product_count'] ?? $products->total(),
            'navType' => $menuData['type'] ?? 'subcategories',
            'navItems' => $menuData['items'] ?? [],
            'budgetPresets' => self::DEPARTMENT_BUDGET_PRESETS[$department] ?? self::DEPARTMENT_BUDGET_PRESETS['accessories'],
            'supportsPta' => $supportsPta,
            'products' => $products,
            'brands' => $brands,
            'stores' => $stores,
            'activeCategory' => $activeCategory,
            'activeBrand' => $activeBrand,
            'activeStore' => $activeStore,
            'activePtaStatus' => $activePtaStatus,
            'activeMinPrice' => $minPrice,
            'activeMaxPrice' => $maxPrice,
            'onlyMultiStore' => $onlyMultiStore,
            'sort' => $sort,
            'activeFilters' => $activeFilters,
            'resetUrl' => route('department.show', ['department' => $department]),
        ]);
    }

    /**
     * Build removable active filter chips pointing cleanly back to this department.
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
    ): array {
        $filters = [];
        $baseParams = array_filter([
            'department' => $department,
            'category' => $activeCategory,
            'brand' => $activeBrand,
            'store' => $activeStore,
            'pta_status' => $activePtaStatus,
            'min_price' => $minPrice !== null ? (int) round($minPrice) : null,
            'max_price' => $maxPrice !== null ? (int) round($maxPrice) : null,
            'multi_store' => $onlyMultiStore ? '1' : null,
            'sort' => $sort !== 'price_asc' ? $sort : null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($activeCategory !== null && isset($categoryConfig[$activeCategory])) {
            $params = $baseParams;
            unset($params['category']);
            $filters[] = [
                'label' => 'Subcategory: '.$categoryConfig[$activeCategory]['label'],
                'remove_url' => route('department.show', $params),
            ];
        }

        if ($activeBrand !== null) {
            $params = $baseParams;
            unset($params['brand']);
            $filters[] = [
                'label' => 'Brand: '.$activeBrand,
                'remove_url' => route('department.show', $params),
            ];
        }

        $budgetLabel = $parser->formatBudgetLabel($minPrice, $maxPrice);
        if ($budgetLabel !== null) {
            $params = $baseParams;
            unset($params['min_price'], $params['max_price']);
            $filters[] = [
                'label' => 'Budget: '.$budgetLabel,
                'remove_url' => route('department.show', $params),
            ];
        }

        if ($activePtaStatus !== null) {
            $ptaLabels = [
                'pta_approved' => 'PTA Approved',
                'non_pta' => 'Non-PTA',
                'jv' => 'JV Locked',
            ];
            $params = $baseParams;
            unset($params['pta_status']);
            $filters[] = [
                'label' => 'PTA: '.($ptaLabels[$activePtaStatus] ?? $activePtaStatus),
                'remove_url' => route('department.show', $params),
            ];
        }

        if ($activeStore !== null) {
            $storeModel = $stores->firstWhere('slug', $activeStore);
            $params = $baseParams;
            unset($params['store']);
            $filters[] = [
                'label' => 'Store: '.($storeModel?->name ?? $activeStore),
                'remove_url' => route('department.show', $params),
            ];
        }

        if ($onlyMultiStore) {
            $params = $baseParams;
            unset($params['multi_store']);
            $filters[] = [
                'label' => 'Compare 2+ stores only',
                'remove_url' => route('department.show', $params),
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
