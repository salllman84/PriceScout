<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutboundClickEvent;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Provides time-windowed outbound referral analytics (7d / 30d / All-Time)
 * from outbound_click_events plus downloadable CSV reports for B2B pitches.
 */
class AdminAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $period = $this->normalizePeriod((string) $request->query('period', '7d'));

        return view('admin.analytics', $this->buildAnalyticsPayload($period));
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

            fputcsv($out, ['Section', 'Period', 'Store', 'Product', 'Active Listings', 'Clicks', 'Share %']);

            foreach ($data['storeBreakdown'] as $row) {
                fputcsv($out, [
                    'Store Summary',
                    $period,
                    $row['store']->name,
                    '-',
                    $row['active_listings'],
                    $row['clicks'],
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

        $eventQuery = OutboundClickEvent::query();
        if ($cutoff !== null) {
            $eventQuery->where('clicked_at', '>=', $cutoff);
        }

        $totalClicks = (int) (clone $eventQuery)->count();

        $clicksByStore = (clone $eventQuery)
            ->selectRaw('store_id, COUNT(*) as aggregate')
            ->groupBy('store_id')
            ->pluck('aggregate', 'store_id')
            ->all();

        $stores = Store::query()
            ->withCount(['listings as active_listings_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('id')
            ->get();

        $storeBreakdown = $stores->map(function (Store $store) use ($clicksByStore, $totalClicks): array {
            $clicks = (int) ($clicksByStore[$store->id] ?? 0);
            $share = $totalClicks > 0 ? round(($clicks / $totalClicks) * 100, 1) : 0.0;

            return [
                'store' => $store,
                'clicks' => $clicks,
                'active_listings' => (int) $store->active_listings_count,
                'share_percent' => $share,
            ];
        })->sortByDesc('clicks')->values();

        $topListingCounts = (clone $eventQuery)
            ->selectRaw('store_listing_id, COUNT(*) as aggregate')
            ->groupBy('store_listing_id')
            ->orderByDesc('aggregate')
            ->limit(20)
            ->pluck('aggregate', 'store_listing_id')
            ->all();

        $listingIds = array_keys($topListingCounts);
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
            ];
        }

        return [
            'period' => $period,
            'totalClicks' => $totalClicks,
            'storeBreakdown' => $storeBreakdown,
            'topListings' => $topListings,
        ];
    }

    private function normalizePeriod(string $period): string
    {
        return in_array($period, ['7d', '30d', 'all'], true) ? $period : '7d';
    }
}
