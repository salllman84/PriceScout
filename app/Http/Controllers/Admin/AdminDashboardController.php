<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutboundClickEvent;
use App\Models\PriceReport;
use App\Models\ScrapeLog;
use App\Models\StoreListing;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;

/**
 * Renders the main /admin overview with KPIs, 7d vs 30d click trends,
 * recent scraper failure alerts, and unread shopper price reports.
 */
class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    public function __invoke(): View
    {
        $now = now();
        $clicks7d = OutboundClickEvent::query()
            ->where('clicked_at', '>=', $now->copy()->subDays(7))
            ->count();
        $clicksPrior7d = OutboundClickEvent::query()
            ->whereBetween('clicked_at', [$now->copy()->subDays(14), $now->copy()->subDays(7)])
            ->count();
        $clicks30d = OutboundClickEvent::query()
            ->where('clicked_at', '>=', $now->copy()->subDays(30))
            ->count();

        $kpis = [
            'active_products' => $this->searchService->countProducts(),
            'active_listings' => $this->searchService->countListings(),
            'multi_store_matches' => $this->searchService->countMultiStoreProducts(),
            'active_price_drops' => $this->searchService->countActivePriceDrops(),
            'total_clicks' => (int) StoreListing::sum('outbound_clicks'),
            'clicks_7d' => $clicks7d,
            'clicks_30d' => $clicks30d,
            'clicks_prior_7d' => $clicksPrior7d,
            'open_reports' => PriceReport::query()->where('status', PriceReport::STATUS_OPEN)->count(),
        ];

        $dailyRows = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = $now->copy()->subDays($i)->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $count = OutboundClickEvent::query()
                ->whereBetween('clicked_at', [$dayStart, $dayEnd])
                ->count();

            $dailyRows[] = [
                'date' => $dayStart->format('M j'),
                'clicks' => $count,
            ];
        }

        $maxDailyClicks = max(1, max(array_column($dailyRows, 'clicks')));

        $scraperAlerts = ScrapeLog::query()
            ->with('store:id,name,slug,logo_path')
            ->where('status', 'failed')
            ->orderByDesc('started_at')
            ->limit(6)
            ->get();

        $openReports = PriceReport::query()
            ->with([
                'product:id,slug,normalized_title,brand,model_number',
                'listing:id,store_id,normalized_price_pkr',
                'listing.store:id,name,slug',
            ])
            ->where('status', PriceReport::STATUS_OPEN)
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'kpis' => $kpis,
            'dailyRows' => $dailyRows,
            'maxDailyClicks' => $maxDailyClicks,
            'scraperAlerts' => $scraperAlerts,
            'openReports' => $openReports,
        ]);
    }
}
