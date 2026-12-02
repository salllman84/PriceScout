<?php

namespace App\Http\Controllers\PartnerPortal;

use App\Domain\Billing\PartnerStatementBuilder;
use App\Domain\Billing\StatementExporterFactory;
use App\Http\Controllers\Controller;
use App\Models\OutboundClickEvent;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Store-scoped click telemetry and polymorphic CSV/HTML partner billing statements (/partner/analytics & /partner/statement).
 */
class PartnerAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');

        $period = (string) $request->query('period', '30d');
        if (! in_array($period, ['7d', '30d', 'all'], true)) {
            $period = '30d';
        }

        $cutoff = match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $baseQuery = OutboundClickEvent::query()->where('store_id', $store->id);
        if ($cutoff !== null) {
            $baseQuery->where('clicked_at', '>=', $cutoff);
        }

        $billableClicks = (clone $baseQuery)->where('is_valid_billable', true)->count();
        $filteredClicks = (clone $baseQuery)->where('is_valid_billable', false)->count();
        $estimatedBillPkr = round($billableClicks * (float) $store->cpc_rate_pkr, 2);

        $topListingCounts = (clone $baseQuery)
            ->where('is_valid_billable', true)
            ->selectRaw('store_listing_id, COUNT(*) as aggregate')
            ->groupBy('store_listing_id')
            ->orderByDesc('aggregate')
            ->limit(25)
            ->pluck('aggregate', 'store_listing_id')
            ->all();

        $listingIds = array_keys($topListingCounts);
        $listingsById = $listingIds !== []
            ? StoreListing::query()
                ->with('product:id,slug,normalized_title,brand,model_number')
                ->where('store_id', $store->id)
                ->whereIn('id', $listingIds)
                ->get()
                ->keyBy('id')
            : collect();

        $topListings = [];
        foreach ($topListingCounts as $lid => $count) {
            $listing = $listingsById->get((int) $lid);
            if ($listing === null) {
                continue;
            }

            $topListings[] = [
                'listing' => $listing,
                'title' => $listing->product ? $listing->product->displayTitle() : $listing->raw_title,
                'clicks' => (int) $count,
            ];
        }

        return view('partner.analytics', [
            'store' => $store,
            'period' => $period,
            'billableClicks' => $billableClicks,
            'filteredClicks' => $filteredClicks,
            'estimatedBillPkr' => $estimatedBillPkr,
            'topListings' => $topListings,
        ]);
    }

    public function statement(
        Request $request,
        PartnerStatementBuilder $builder,
        StatementExporterFactory $exporterFactory,
    ): Response {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');
        $range = (string) $request->query('range', '30d');
        $format = strtolower(trim((string) $request->query('format', 'html')));
        if (! in_array($format, ['csv', 'html'], true)) {
            $format = 'html';
        }

        // Reuse the exact shared billing builder & exporter hierarchy—zero duplicated math.
        $statement = $builder->build($store, $range);

        return $exporterFactory->make($format)->export($statement);
    }
}
