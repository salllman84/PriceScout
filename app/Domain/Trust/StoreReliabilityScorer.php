<?php

namespace App\Domain\Trust;

use App\Models\PriceReport;
use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Computes transparent 0.0-5.0 star reliability scores per store in batched SQL (zero N+1),
 * weighting Scrape Uptime (35%), Price Accuracy (30%), Catalog Freshness (20%), and Partner Trust (15%).
 */
class StoreReliabilityScorer
{
    public const CACHE_KEY = 'pricescout:store_reliability';

    public const CACHE_TTL_MINUTES = 30;

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Return cached reliability scores keyed by store_id.
     *
     * @return array<int, array{
     *     score: float,
     *     label: string,
     *     tooltip: string,
     *     breakdown: array{uptime_pct: float, accuracy_pct: float, freshness_pct: float, trust_pct: float}
     * }>
     */
    public function getAllScores(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn (): array => $this->computeAll()
        );
    }

    /**
     * Look up reliability score data for a single store ID from the cached map.
     *
     * @return array{
     *     score: float,
     *     label: string,
     *     tooltip: string,
     *     breakdown: array{uptime_pct: float, accuracy_pct: float, freshness_pct: float, trust_pct: float}
     * }
     */
    public function forStore(int $storeId): array
    {
        $all = $this->getAllScores();

        return $all[$storeId] ?? [
            'score' => 3.5,
            'label' => '3.5',
            'tooltip' => 'Baseline reliability score',
            'breakdown' => ['uptime_pct' => 70.0, 'accuracy_pct' => 100.0, 'freshness_pct' => 50.0, 'trust_pct' => 0.0],
        ];
    }

    /**
     * Execute 4 batched queries across all stores with zero N+1 lookups.
     *
     * @return array<int, array<string, mixed>>
     */
    private function computeAll(): array
    {
        $stores = Store::query()->orderBy('id')->get();
        $cutoff30d = now()->subDays(30);

        $scrapeStats = DB::table('scrape_logs')
            ->where('started_at', '>=', $cutoff30d)
            ->selectRaw("store_id, COUNT(*) as total_runs, SUM(CASE WHEN status IN ('success', 'partial') THEN 1 ELSE 0 END) as ok_runs")
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        $listingStats = DB::table('store_listings')
            ->where('is_active', true)
            ->selectRaw('store_id, COUNT(*) as active_count, MAX(last_scraped_at) as last_scraped_at')
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        $reportStats = DB::table('price_reports as pr')
            ->join('store_listings as sl', 'sl.id', '=', 'pr.store_listing_id')
            ->whereIn('pr.status', [PriceReport::STATUS_OPEN, PriceReport::STATUS_IN_REVIEW])
            ->selectRaw('sl.store_id, COUNT(*) as dispute_count')
            ->groupBy('sl.store_id')
            ->pluck('dispute_count', 'store_id')
            ->all();

        $results = [];
        $now = now();

        foreach ($stores as $store) {
            $sid = (int) $store->id;

            // 1. Scrape Uptime (35%)
            $sRow = $scrapeStats->get($sid);
            $lRow = $listingStats->get($sid);
            $activeListings = (int) ($lRow->active_count ?? 0);

            if ($sRow !== null && (int) $sRow->total_runs > 0) {
                $uptimeRatio = ((int) $sRow->ok_runs) / ((int) $sRow->total_runs);
            } else {
                $uptimeRatio = $activeListings > 0 ? 0.85 : 0.50;
            }

            // 2. Price Accuracy (30%)
            $disputes = (int) ($reportStats[$sid] ?? 0);
            if ($activeListings > 0) {
                $disputeRatio = $disputes / max(1, $activeListings);
                $accuracyRatio = max(0.0, 1.0 - min(1.0, $disputeRatio * 10.0));
            } else {
                $accuracyRatio = $disputes === 0 ? 0.85 : 0.40;
            }

            // 3. Catalog Freshness (20%)
            $freshnessRatio = 0.25;
            if (! empty($lRow?->last_scraped_at)) {
                $hoursOld = max(0, Carbon::parse($lRow->last_scraped_at)->diffInHours($now));
                $freshnessRatio = match (true) {
                    $hoursOld <= 36 => 1.0,
                    $hoursOld <= 72 => 0.75,
                    $hoursOld <= 168 => 0.50,
                    default => 0.20,
                };
            } elseif ($sRow !== null && (int) $sRow->ok_runs > 0) {
                $freshnessRatio = 0.90;
            }

            // 4. Partner Trust & Fulfillment Completeness (15%)
            $trustRatio = 0.0;
            if ((bool) $store->is_verified_partner) {
                $trustRatio += 0.50;
            }
            if (! empty($store->shipping_summary)) {
                $trustRatio += 0.25;
            }
            if (! empty($store->warranty_summary)) {
                $trustRatio += 0.25;
            }

            $composite = (0.35 * $uptimeRatio)
                + (0.30 * $accuracyRatio)
                + (0.20 * $freshnessRatio)
                + (0.15 * $trustRatio);

            $score = round(min(5.0, max(0.0, $composite * 5.0)), 1);

            $uptimePct = round($uptimeRatio * 100, 0);
            $accuracyPct = round($accuracyRatio * 100, 0);
            $freshnessPct = round($freshnessRatio * 100, 0);
            $trustPct = round($trustRatio * 100, 0);

            $results[$sid] = [
                'score' => $score,
                'label' => number_format($score, 1),
                'tooltip' => "Uptime {$uptimePct}% · Accuracy {$accuracyPct}% · Freshness {$freshnessPct}% · Partner Trust {$trustPct}%",
                'breakdown' => [
                    'uptime_pct' => $uptimePct,
                    'accuracy_pct' => $accuracyPct,
                    'freshness_pct' => $freshnessPct,
                    'trust_pct' => $trustPct,
                ],
            ];
        }

        return $results;
    }
}
