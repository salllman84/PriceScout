<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreListing;
use App\Services\CatalogNavigationService;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Internal founder operations dashboard (/ops) displaying KPI totals,
 * per-store scraper health, affiliate link configuration, top clicked offers,
 * and one-click navigation/homepage cache invalidation.
 */
class OpsController extends Controller
{
    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    public function index(): View
    {
        $kpis = [
            'active_products' => $this->searchService->countProducts(),
            'active_listings' => $this->searchService->countListings(),
            'multi_store_matches' => $this->searchService->countMultiStoreProducts(),
            'total_outbound_clicks' => (int) StoreListing::sum('outbound_clicks'),
            'active_price_drops' => $this->searchService->countActivePriceDrops(),
        ];

        $stores = Store::query()
            ->with('latestScrapeLog')
            ->withCount([
                'listings as active_listings_count' => fn ($q) => $q->where('is_active', true),
                'listings as inactive_listings_count' => fn ($q) => $q->where('is_active', false),
            ])
            ->withSum('listings as total_clicks', 'outbound_clicks')
            ->withMax('listings as last_listing_scraped_at', 'last_scraped_at')
            ->orderBy('id')
            ->get();

        $topClickedListings = StoreListing::query()
            ->with([
                'product:id,slug,normalized_title,brand,model_number',
                'store:id,name,slug,logo_path',
            ])
            ->where('outbound_clicks', '>', 0)
            ->orderByDesc('outbound_clicks')
            ->orderBy('id')
            ->limit(15)
            ->get();

        return view('ops', [
            'kpis' => $kpis,
            'stores' => $stores,
            'topClickedListings' => $topClickedListings,
        ]);
    }

    public function toggleStore(Store $store): RedirectResponse
    {
        $store->update(['is_active' => ! $store->is_active]);
        CatalogNavigationService::clearCache();

        return redirect()
            ->route('ops.index')
            ->with('ops_status', "{$store->name} marked ".($store->is_active ? 'active' : 'inactive').'.');
    }

    public function updateAffiliate(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'affiliate_url_template' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && preg_match('/^https?:\/\//i', $trimmed) !== 1) {
                        $fail('Affiliate template must start with http:// or https://');
                    }
                },
            ],
        ]);

        $template = trim((string) ($validated['affiliate_url_template'] ?? ''));

        $store->update([
            'affiliate_url_template' => $template !== '' ? $template : null,
        ]);

        return redirect()
            ->route('ops.index')
            ->with('ops_status', "Updated affiliate URL template for {$store->name}.");
    }

    public function clearCache(): RedirectResponse
    {
        CatalogNavigationService::clearCache();

        return redirect()
            ->route('ops.index')
            ->with('ops_status', 'Navigation & homepage cache cleared.');
    }
}
