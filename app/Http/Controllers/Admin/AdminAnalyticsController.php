<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Billing\PartnerStatementBuilder;
use App\Domain\Billing\StatementExporterFactory;
use App\Domain\Pricing\CompetitorMatrixService;
use App\Http\Controllers\Controller;
use App\Models\OutboundClickEvent;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Provides time-windowed outbound referral analytics (7d / 30d / All-Time)
 * separating valid billable clicks from filtered bot/duplicate traffic,
 * breaking down performance by monetization channel, and exporting B2B CSVs.
 */
class AdminAnalyticsController extends Controller
{
    private const CHANNEL_LABELS = [
        'custom_affiliate' => 'Custom Affiliate Link',
        'store_affiliate' => 'Store Affiliate Template',
        'utm_referral' => 'Default UTM Referral',
    ];

    public function index(Request $request, CompetitorMatrixService $matrixService): View
    {
        $period = $this->normalizePeriod((string) $request->query('period', '7d'));

        return view('admin.analytics', array_merge(
            $this->buildAnalyticsPayload($period),
            ['competitorMatrix' => $matrixService->getMatrix()]
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $period = $this->normalizePeriod((string) $request->query('period', '30d'));
        $data = $this->buildAnalyticsPayload($period);
        $filename = 'pricescout-analytics-'.$period.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($data, $period): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Section',
                'Period',
                'Label / Store',
                'Product',
                'Active Listings',
                'Valid Billable Clicks',
                'Filtered Bot/Duplicate Clicks',
                'Share %',
            ]);

            foreach ($data['channelBreakdown'] as $row) {
                fputcsv($out, [
                    'Monetization Channel',
                    $period,
                    $row['label'].' ('.$row['channel'].')',
                    '-',
                    '-',
                    $row['clicks'],
                    '-',
                    $row['share_percent'].'%',
                ]);
            }

            foreach ($data['storeBreakdown'] as $row) {
                fputcsv($out, [
                    'Store Summary',
                    $period,
                    $row['store']->name,
                    '-',
                    $row['active_listings'],
                    $row['clicks'],
                    $row['filtered_clicks'],
                    $row['share_percent'].'%',
                ]);
            }

            foreach ($data['topListings'] as $row) {
                fputcsv($out, [
                    'Top Product',
                    $period,
                    $row['listing']->store?->name ?? 'Unknown',
                    $row['title'],
                    '-',
                    $row['clicks'],
                    $row['filtered_clicks'],
                    '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAnalyticsPayload(string $period): array
    {
        $cutoff = match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $baseQuery = OutboundClickEvent::query();
        if ($cutoff !== null) {
            $baseQuery->where('clicked_at', '>=', $cutoff);
        }

        $validQuery = (clone $baseQuery)->where('is_valid_billable', true);
        $filteredQuery = (clone $baseQuery)->where('is_valid_billable', false);

        $validClicks = (int) (clone $validQuery)->count();
        $filteredClicks = (int) (clone $filteredQuery)->count();

        $clicksByChannel = (clone $validQuery)
            ->selectRaw('channel, COUNT(*) as aggregate')
            ->groupBy('channel')
            ->pluck('aggregate', 'channel')
            ->all();

        $channelBreakdown = [];
        foreach (self::CHANNEL_LABELS as $channelKey => $label) {
            $count = (int) ($clicksByChannel[$channelKey] ?? 0);
            $share = $validClicks > 0 ? round(($count / $validClicks) * 100, 1) : 0.0;

            $channelBreakdown[] = [
                'channel' => $channelKey,
                'label' => $label,
                'clicks' => $count,
                'share_percent' => $share,
            ];
        }

        $validByStore = (clone $validQuery)
            ->selectRaw('store_id, COUNT(*) as aggregate')
            ->groupBy('store_id')
            ->pluck('aggregate', 'store_id')
            ->all();

        $filteredByStore = (clone $filteredQuery)
            ->selectRaw('store_id, COUNT(*) as aggregate')
            ->groupBy('store_id')
            ->pluck('aggregate', 'store_id')
            ->all();

        $stores = Store::query()
            ->withCount(['listings as active_listings_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('id')
            ->get();

        $storeBreakdown = $stores->map(function (Store $store) use ($validByStore, $filteredByStore, $validClicks): array {
            $clicks = (int) ($validByStore[$store->id] ?? 0);
            $filtered = (int) ($filteredByStore[$store->id] ?? 0);
            $share = $validClicks > 0 ? round(($clicks / $validClicks) * 100, 1) : 0.0;

            return [
                'store' => $store,
                'clicks' => $clicks,
                'filtered_clicks' => $filtered,
                'active_listings' => (int) $store->active_listings_count,
                'share_percent' => $share,
            ];
        })->sortByDesc('clicks')->values();

        $topListingCounts = (clone $validQuery)
            ->selectRaw('store_listing_id, COUNT(*) as aggregate')
            ->groupBy('store_listing_id')
            ->orderByDesc('aggregate')
            ->limit(20)
            ->pluck('aggregate', 'store_listing_id')
            ->all();

        $listingIds = array_keys($topListingCounts);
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
                ->with([
                    'store:id,name,slug,logo_path',
                    'product:id,slug,normalized_title,brand,model_number',
                ])
                ->whereIn('id', $listingIds)
                ->get()
                ->keyBy('id')
            : collect();

        $topListings = [];
        foreach ($topListingCounts as $listingId => $clicks) {
            $listing = $listingsById->get((int) $listingId);
            if ($listing === null) {
                continue;
            }

            $topListings[] = [
                'listing' => $listing,
                'title' => $listing->product ? $listing->product->displayTitle() : $listing->raw_title,
                'clicks' => (int) $clicks,
                'filtered_clicks' => (int) ($filteredByListing[(int) $listingId] ?? 0),
            ];
        }

        return [
            'period' => $period,
            'totalClicks' => $validClicks,
            'filteredClicks' => $filteredClicks,
            'channelBreakdown' => $channelBreakdown,
            'storeBreakdown' => $storeBreakdown,
            'topListings' => $topListings,
        ];
    }

    private function normalizePeriod(string $period): string
    {
        return in_array($period, ['7d', '30d', 'all'], true) ? $period : '7d';
    }

    public function statement(
        Request $request,
        Store $store,
        PartnerStatementBuilder $statementBuilder,
        StatementExporterFactory $exporterFactory,
    ): Response {
        $range = (string) $request->query('range', '30d');
        $format = strtolower(trim((string) $request->query('format', 'html')));
        if (! in_array($format, ['csv', 'html'], true)) {
            $format = 'html';
        }

        $statement = $statementBuilder->build($store, $range);

        return $exporterFactory->make($format)->export($statement);
    }
}
