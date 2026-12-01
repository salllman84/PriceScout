<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the 5-department header navigation, homepage showcase metadata,
 * and department-scoped subcategory or brand breakdown menus with live counts.
 */
class CatalogNavigationService
{
    private const BRAND_NAV_DEPARTMENTS = ['laptops', 'mobiles', 'tablets'];

    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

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
