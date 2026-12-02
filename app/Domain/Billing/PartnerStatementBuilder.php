<?php

namespace App\Domain\Billing;

use App\Models\OutboundClickEvent;
use App\Models\Store;
use App\Models\StoreListing;

/**
 * Aggregates verified billable vs. filtered bot/duplicate referral clicks,
 * CPC rates, and top clicked SKUs into a PartnerStatementDto.
 */
class PartnerStatementBuilder
{
    public function build(Store $store, string $range = '30d'): PartnerStatementDto
    {
        $normalizedRange = in_array($range, ['7d', '30d', '90d', 'all'], true) ? $range : '30d';
        $now = now();

        $periodStart = match ($normalizedRange) {
            '7d' => $now->copy()->subDays(7),
            '30d' => $now->copy()->subDays(30),
            '90d' => $now->copy()->subDays(90),
            default => null,
        };

        $baseQuery = OutboundClickEvent::query()->where('store_id', $store->id);
        if ($periodStart !== null) {
            $baseQuery->where('clicked_at', '>=', $periodStart);
        }

        $validQuery = (clone $baseQuery)->where('is_valid_billable', true);
        $filteredQuery = (clone $baseQuery)->where('is_valid_billable', false);

        $validClicks = (int) (clone $validQuery)->count();
        $filteredClicks = (int) (clone $filteredQuery)->count();

        $cpcRate = round((float) $store->cpc_rate_pkr, 2);
        $estimatedTotal = round($validClicks * $cpcRate, 2);

        $validByListing = (clone $validQuery)
            ->selectRaw('store_listing_id, COUNT(*) as aggregate')
            ->groupBy('store_listing_id')
            ->orderByDesc('aggregate')
            ->limit(25)
            ->pluck('aggregate', 'store_listing_id')
            ->all();

        $listingIds = array_keys($validByListing);

        $filteredByListing = $listingIds !== []
            ? (clone $filteredQuery)
                ->whereIn('store_listing_id', $listingIds)
                ->selectRaw('store_listing_id, COUNT(*) as aggregate')
                ->groupBy('store_listing_id')
                ->pluck('aggregate', 'store_listing_id')
                ->all()
            : [];

        $listingsById = $listingIds !== []
            ? StoreListing::query()
                ->with('product:id,slug,normalized_title,brand,model_number')
                ->whereIn('id', $listingIds)
                ->get(['id', 'product_id', 'raw_title', 'product_url'])
                ->keyBy('id')
            : collect();

        $topSkus = [];
        foreach ($validByListing as $listingId => $billableCount) {
            $listing = $listingsById->get((int) $listingId);
            if ($listing === null) {
                continue;
            }

            $billableInt = (int) $billableCount;
            $topSkus[] = [
                'listing_id' => (int) $listingId,
                'title' => $listing->product ? $listing->product->displayTitle() : $listing->raw_title,
                'product_url' => (string) $listing->product_url,
                'billable_clicks' => $billableInt,
                'filtered_clicks' => (int) ($filteredByListing[(int) $listingId] ?? 0),
                'line_total_pkr' => round($billableInt * $cpcRate, 2),
            ];
        }

        return new PartnerStatementDto(
            store: $store,
            range: $normalizedRange,
            periodStart: $periodStart,
            periodEnd: $now,
            validBillableClicks: $validClicks,
            filteredClicks: $filteredClicks,
            cpcRatePkr: $cpcRate,
            estimatedTotalPkr: $estimatedTotal,
            topSkus: $topSkus,
            generatedAt: $now,
        );
    }
}
