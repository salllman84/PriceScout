<?php

namespace App\Domain\Widgets;

use App\Models\OutboundClickEvent;
use App\Models\Store;

/**
 * Estimates 30-day B2B CPC revenue across stores based on verified billable referral clicks
 * and store-configured CPC rates (zero modifications needed to AdminDashboardController).
 */
class RevenueEstimateWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'revenue_estimate';
    }

    public function title(): string
    {
        return 'Estimated 30d B2B CPC Revenue';
    }

    public function requiredPermission(): string
    {
        return 'analytics.view';
    }

    public function priority(): int
    {
        return 25;
    }

    public function resolveData(): array
    {
        $cutoff = now()->subDays(30);

        $clicksByStore = OutboundClickEvent::query()
            ->where('is_valid_billable', true)
            ->where('clicked_at', '>=', $cutoff)
            ->selectRaw('store_id, COUNT(*) as aggregate')
            ->groupBy('store_id')
            ->pluck('aggregate', 'store_id')
            ->all();

        $stores = Store::query()->where('is_active', true)->orderBy('id')->get();
        $totalEstimatedPkr = 0.0;
        $totalBillableClicks = 0;
        $verifiedPartnersCount = 0;
        $monetizedStoresCount = 0;
        $storeRows = [];

        foreach ($stores as $store) {
            if ((bool) $store->is_verified_partner) {
                $verifiedPartnersCount++;
            }

            $cpcRate = round((float) $store->cpc_rate_pkr, 2);
            if ($cpcRate > 0) {
                $monetizedStoresCount++;
            }

            $clicks = (int) ($clicksByStore[$store->id] ?? 0);
            $totalBillableClicks += $clicks;
            $estimatedPkr = round($clicks * $cpcRate, 2);
            $totalEstimatedPkr += $estimatedPkr;

            if ($cpcRate > 0 || $clicks > 0) {
                $storeRows[] = [
                    'store' => $store,
                    'clicks' => $clicks,
                    'cpc_rate_pkr' => $cpcRate,
                    'estimated_pkr' => $estimatedPkr,
                ];
            }
        }

        usort($storeRows, fn (array $a, array $b): int => $b['estimated_pkr'] <=> $a['estimated_pkr'] ?: ($b['clicks'] <=> $a['clicks']));

        return [
            'total_estimated_pkr' => round($totalEstimatedPkr, 2),
            'total_billable_30d' => $totalBillableClicks,
            'verified_partners_count' => $verifiedPartnersCount,
            'monetized_stores_count' => $monetizedStoresCount,
            'top_stores' => array_slice($storeRows, 0, 5),
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.revenue-estimate';
    }
}
