<?php

namespace App\Domain\Widgets;

use App\Models\ScrapeLog;
use App\Models\Store;

/**
 * Displays store scraper fleet SLA health %, healthy vs failing store counts, and active failure diagnostics.
 */
class ScraperFleetSlaWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'scraper_fleet_sla';
    }

    public function title(): string
    {
        return 'Scraper Fleet SLA & Error Alerts';
    }

    public function requiredPermission(): string
    {
        return 'stores.view';
    }

    public function priority(): int
    {
        return 30;
    }

    public function resolveData(): array
    {
        $stores = Store::query()
            ->with('latestScrapeLog')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $totalStores = $stores->count();
        $failingAlerts = [];
        $healthyCount = 0;

        foreach ($stores as $store) {
            $latest = $store->latestScrapeLog;
            if ($latest !== null && $latest->status === 'failed') {
                $failingAlerts[] = [
                    'store' => $store,
                    'started_at' => $latest->started_at,
                    'error_details' => $latest->error_details ?: 'Scrape failed without error message.',
                ];
            } else {
                $healthyCount++;
            }
        }

        $recentTotalRuns = ScrapeLog::query()->where('started_at', '>=', now()->subDays(30))->count();
        $recentSuccessRuns = ScrapeLog::query()
            ->where('started_at', '>=', now()->subDays(30))
            ->whereIn('status', ['success', 'partial'])
            ->count();

        $uptimePercent = $recentTotalRuns > 0
            ? round(($recentSuccessRuns / $recentTotalRuns) * 100, 1)
            : ($totalStores > 0 ? round(($healthyCount / $totalStores) * 100, 1) : 100.0);

        return [
            'total_stores' => $totalStores,
            'healthy_stores' => $healthyCount,
            'failing_stores' => count($failingAlerts),
            'uptime_percent' => $uptimePercent,
            'alerts' => array_slice($failingAlerts, 0, 5),
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.scraper-fleet-sla';
    }
}
