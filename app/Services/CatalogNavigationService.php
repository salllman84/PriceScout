<?php

namespace App\Services;

use App\Domain\Catalog\CatalogGuardrailService;
use App\Domain\Currency\CurrencyRateService;
use App\Domain\Pricing\CompetitorMatrixService;
use App\Domain\Search\SearchSynonymService;
use App\Domain\Trust\StoreReliabilityScorer;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the 5-department header navigation, homepage showcase metadata,
 * and department-scoped subcategory or brand breakdown menus with live counts.
 */
class CatalogNavigationService
{
    public const CACHE_KEY_MENU = 'pricescout:nav:departments';

    public const CACHE_KEY_HOME = 'pricescout:home:payload';

    public const CACHE_KEY_STORE_COUNT = 'pricescout:active_store_count';

    public const CACHE_TTL_MINUTES = 30;

    private const BRAND_NAV_DEPARTMENTS = ['laptops', 'mobiles', 'tablets'];

    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    /**
     * Clear cached navigation & homepage payloads after catalog matching updates.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_MENU);
        Cache::forget(self::CACHE_KEY_HOME);
        Cache::forget(self::CACHE_KEY_STORE_COUNT);
        SiteSettingsService::clearCache();
        SearchSynonymService::clearCache();
        CompetitorMatrixService::clearCache();
        StoreReliabilityScorer::clearCache();
        CurrencyRateService::clearCache();
        CatalogGuardrailService::clearCache();
    }

    /**
     * Build the 5 parent departments with subcategory counts (for PC Components & Accessories)
     * or top brand counts (for Laptops, Mobile Phones & Tablets).
     *
     * @return list<array{
     *     slug: string,
     *     label: string,
     *     url: string,
     *     type: string,
     *     product_count: int,
     *     items: list<array{slug: string, label: string, count: int, url: string}>
     * }>
     */
    public function getDepartmentMenuData(): array
    {
        return Cache::remember(self::CACHE_KEY_MENU, now()->addMinutes(self::CACHE_TTL_MINUTES), function (): array {
            return $this->buildDepartmentMenuData();
        });
    }

    public function getActiveStoreCount(): int
    {
        return (int) Cache::remember(self::CACHE_KEY_STORE_COUNT, now()->addMinutes(self::CACHE_TTL_MINUTES), function (): int {
            return Store::query()->where('is_active', true)->count();
        });
    }

    /**
     * Compute live 5-department navigation data directly from the database.
     *
     * @return list<array{
     *     slug: string,
     *     label: string,
     *     url: string,
     *     type: string,
     *     product_count: int,
     *     items: list<array{slug: string, label: string, count: int, url: string}>
     * }>
     */
    private function buildDepartmentMenuData(): array
    {
        $departmentsConfig = config('categories.departments', []);
        $categoriesConfig = config('categories.items', []);

        $categoryCounts = Product::query()
            ->selectRaw('category, COUNT(*) as aggregate')
            ->whereNotNull('category')
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->groupBy('category')
            ->pluck('aggregate', 'category');

        $departmentCounts = Product::query()
            ->selectRaw('department, COUNT(*) as aggregate')
            ->whereNotNull('department')
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->groupBy('department')
            ->pluck('aggregate', 'department');

        $brandRows = Product::query()
            ->selectRaw('department, brand, COUNT(*) as aggregate')
            ->whereIn('department', self::BRAND_NAV_DEPARTMENTS)
            ->whereNotNull('brand')
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->groupBy('department', 'brand')
            ->orderByDesc('aggregate')
            ->get();

        $brandsByDepartment = [];
        foreach ($brandRows as $row) {
            $dept = (string) $row->department;
            if (! isset($brandsByDepartment[$dept])) {
                $brandsByDepartment[$dept] = [];
            }

            if (count($brandsByDepartment[$dept]) < 9) {
                $brandsByDepartment[$dept][] = [
                    'slug' => (string) $row->brand,
                    'label' => (string) $row->brand,
                    'count' => (int) $row->aggregate,
                    'url' => route('department.show', [
                        'department' => $dept,
                        'brand' => (string) $row->brand,
                    ]),
                ];
            }
        }

        $result = [];

        foreach ($departmentsConfig as $slug => $meta) {
            $deptCategories = $meta['categories'] ?? [];
            $usesBrands = in_array($slug, self::BRAND_NAV_DEPARTMENTS, true);

            $categorySum = 0;
            foreach ($deptCategories as $catSlug) {
                $categorySum += (int) ($categoryCounts[$catSlug] ?? 0);
            }

            $totalCount = max((int) ($departmentCounts[$slug] ?? 0), $categorySum);

            if ($usesBrands) {
                $items = $brandsByDepartment[$slug] ?? [];
            } else {
                $items = [];
                foreach ($deptCategories as $catSlug) {
                    $items[] = [
                        'slug' => $catSlug,
                        'label' => $categoriesConfig[$catSlug]['label'] ?? ucfirst($catSlug),
                        'count' => (int) ($categoryCounts[$catSlug] ?? 0),
                        'url' => route('department.show', [
                            'department' => $slug,
                            'category' => $catSlug,
                        ]),
                    ];
                }
            }

            $result[] = [
                'slug' => $slug,
                'label' => $meta['label'],
                'url' => route('department.show', ['department' => $slug]),
                'type' => $usesBrands ? 'brands' : 'subcategories',
                'product_count' => $totalCount,
                'items' => $items,
            ];
        }

        return $result;
    }

    /**
     * Fallback static department links used only if DB is unavailable (e.g. during unmigrated 404).
     *
     * @return list<array<string, mixed>>
     */
    public function getStaticFallback(): array
    {
        $departmentsConfig = config('categories.departments', []);
        $categoriesConfig = config('categories.items', []);
        $result = [];

        foreach ($departmentsConfig as $slug => $meta) {
            $usesBrands = in_array($slug, self::BRAND_NAV_DEPARTMENTS, true);
            $items = [];

            if (! $usesBrands) {
                foreach ($meta['categories'] ?? [] as $catSlug) {
                    $items[] = [
                        'slug' => $catSlug,
                        'label' => $categoriesConfig[$catSlug]['label'] ?? ucfirst($catSlug),
                        'count' => 0,
                        'url' => route('department.show', ['department' => $slug, 'category' => $catSlug]),
                    ];
                }
            }

            $result[] = [
                'slug' => $slug,
                'label' => $meta['label'],
                'url' => route('department.show', ['department' => $slug]),
                'type' => $usesBrands ? 'brands' : 'subcategories',
                'product_count' => 0,
                'items' => $items,
            ];
        }

        return $result;
    }
}
