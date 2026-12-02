<?php

namespace App\Domain\Widgets;

use App\Services\ProductSearchService;

/**
 * Displays core catalog inventory & comparison health metrics.
 */
class CatalogHealthWidget extends AbstractDashboardWidget
{
    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    public function key(): string
    {
        return 'catalog_health';
    }

    public function title(): string
    {
        return 'Catalog & Comparison Health';
    }

    public function requiredPermission(): string
    {
        return 'overview.view';
    }

    public function priority(): int
    {
        return 10;
    }

    public function resolveData(): array
    {
        return [
            'active_products' => $this->searchService->countProducts(),
            'active_listings' => $this->searchService->countListings(),
            'multi_store_matches' => $this->searchService->countMultiStoreProducts(),
            'active_price_drops' => $this->searchService->countActivePriceDrops(),
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.catalog-health';
    }
}
