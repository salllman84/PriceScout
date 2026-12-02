<?php

namespace App\Http\Controllers\PartnerPortal;

use App\Domain\Pricing\CompetitorMatrixService;
use App\Domain\Trust\StoreReliabilityScorer;
use App\Http\Controllers\Controller;
use App\Models\OutboundClickEvent;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Store-scoped Merchant Partner KPI overview dashboard (/partner).
 */
class PartnerOverviewController extends Controller
{
    public function __invoke(
        Request $request,
        CompetitorMatrixService $matrixService,
        StoreReliabilityScorer $reliabilityScorer,
    ): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');

        $activeListings = StoreListing::query()
            ->where('store_id', $store->id)
            ->where('is_active', true)
            ->count();

        $inactiveListings = StoreListing::query()
            ->where('store_id', $store->id)
            ->where('is_active', false)
            ->count();

        $latestScrape = $store->latestScrapeLog()->first();

        $clicks7d = OutboundClickEvent::query()
            ->where('store_id', $store->id)
            ->where('is_valid_billable', true)
            ->where('clicked_at', '>=', now()->subDays(7))
            ->count();

        $clicks30d = OutboundClickEvent::query()
            ->where('store_id', $store->id)
            ->where('is_valid_billable', true)
            ->where('clicked_at', '>=', now()->subDays(30))
            ->count();

        $filtered30d = OutboundClickEvent::query()
            ->where('store_id', $store->id)
            ->where('is_valid_billable', false)
            ->where('clicked_at', '>=', now()->subDays(30))
            ->count();

        $cpcRate = round((float) $store->cpc_rate_pkr, 2);
        $estimated30dPkr = round($clicks30d * $cpcRate, 2);
        $benchmark = $matrixService->getStoreSummary($store->id);
        $reliabilityScore = $reliabilityScorer->forStore($store->id);

        return view('partner.overview', [
            'store' => $store,
            'activeListings' => $activeListings,
            'inactiveListings' => $inactiveListings,
            'latestScrape' => $latestScrape,
            'clicks7d' => $clicks7d,
            'clicks30d' => $clicks30d,
            'filtered30d' => $filtered30d,
            'cpcRate' => $cpcRate,
            'estimated30dPkr' => $estimated30dPkr,
            'benchmark' => $benchmark,
            'reliabilityScore' => $reliabilityScore,
        ]);
    }
}
