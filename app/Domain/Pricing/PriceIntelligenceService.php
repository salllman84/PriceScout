<?php

namespace App\Domain\Pricing;

use App\Models\PriceHistory;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Computes 30d/90d daily lowest-price time series, All-Time Low (ATL),
 * 30-day statistical median, inflated fake-discount warnings, and Deal Quality Scores (0-100).
 */
class PriceIntelligenceService
{
    /**
     * Analyze historical pricing intelligence for one canonical product.
     *
     * @return array{
     *     series_30d: list<array{date: string, label: string, price: int}>,
     *     series_90d: list<array{date: string, label: string, price: int}>,
     *     current_min_pkr: int,
     *     all_time_low_pkr: ?int,
     *     data_point_count: int,
     *     median_30d_pkr: ?float,
     *     is_all_time_low: bool,
     *     is_inflated_discount: bool,
     *     deal_quality_score: int
     * }
     */
    public function analyze(
        Product $product,
        ?float $currentMinOverride = null,
        ?float $highestOfferOverride = null,
    ): array {
        $currentMin = $currentMinOverride
            ?? $product->current_min_price_pkr
            ?? (float) ($product->listings->where('is_active', true)->min('normalized_price_pkr') ?? 0);
        $currentMinPkr = (int) round((float) $currentMin);

        $highestOffer = $highestOfferOverride
            ?? (float) ($product->listings->where('is_active', true)->max('normalized_price_pkr') ?? $currentMinPkr);
        $spreadSavings = max(0.0, $highestOffer - $currentMinPkr);

        $allHistory = PriceHistory::query()
            ->where('product_id', $product->id)
            ->where('in_stock', true)
            ->orderBy('recorded_at', 'asc')
            ->get(['price_pkr', 'recorded_at']);

        $dataPointCount = $allHistory->count();
        $allTimeLowPkr = $dataPointCount > 0 ? (int) $allHistory->min('price_pkr') : ($currentMinPkr > 0 ? $currentMinPkr : null);

        $cutoff90d = now()->subDays(90)->startOfDay();
        $cutoff30d = now()->subDays(30)->startOfDay();

        $dailyMin90 = [];
        $prices30d = [];

        foreach ($allHistory as $point) {
            if ($point->recorded_at === null) {
                continue;
            }

            if ($point->recorded_at->gte($cutoff90d)) {
                $day = $point->recorded_at->format('Y-m-d');
                $price = (int) $point->price_pkr;
                $dailyMin90[$day] = isset($dailyMin90[$day]) ? min($dailyMin90[$day], $price) : $price;
            }

            if ($point->recorded_at->gte($cutoff30d)) {
                $prices30d[] = (int) $point->price_pkr;
            }
        }

        ksort($dailyMin90);

        $series90d = [];
        $series30d = [];
        $cutoff30Key = $cutoff30d->format('Y-m-d');

        foreach ($dailyMin90 as $dateKey => $price) {
            $item = [
                'date' => $dateKey,
                'label' => date('M j', strtotime($dateKey)),
                'price' => $price,
            ];
            $series90d[] = $item;
            if ($dateKey >= $cutoff30Key) {
                $series30d[] = $item;
            }
        }

        $median30d = $this->median($prices30d);

        $isAllTimeLow = $dataPointCount >= 2
            && $currentMinPkr > 0
            && $allTimeLowPkr !== null
            && $currentMinPkr <= $allTimeLowPkr;

        $isInflatedDiscount = $product->hasPriceDrop()
            && $median30d !== null
            && $median30d > 0
            && $currentMinPkr > $median30d;

        $dealQualityScore = $this->computeDealScore(
            product: $product,
            currentMinPkr: $currentMinPkr,
            median30d: $median30d,
            isAllTimeLow: $isAllTimeLow,
            isInflatedDiscount: $isInflatedDiscount,
            spreadSavings: $spreadSavings,
            highestOffer: $highestOffer,
        );

        return [
            'series_30d' => $series30d,
            'series_90d' => $series90d,
            'current_min_pkr' => $currentMinPkr,
            'all_time_low_pkr' => $allTimeLowPkr,
            'data_point_count' => $dataPointCount,
            'median_30d_pkr' => $median30d,
            'is_all_time_low' => $isAllTimeLow,
            'is_inflated_discount' => $isInflatedDiscount,
            'deal_quality_score' => $dealQualityScore,
        ];
    }

    /**
     * Batch-attach Deal Quality Scores, ATL flags, and inflated-discount flags onto a collection of deals.
     *
     * @param  iterable<int, Product>  $products
     */
    public function attachDealScores(iterable $products): void
    {
        $collection = $products instanceof Collection ? $products : collect($products);
        $productIds = $collection->pluck('id')->filter()->values()->all();

        if ($productIds === []) {
            return;
        }

        $cutoff30d = now()->subDays(30)->startOfDay();
        $historyRows = PriceHistory::query()
            ->whereIn('product_id', $productIds)
            ->where('in_stock', true)
            ->get(['product_id', 'price_pkr', 'recorded_at']);

        $allStats = [];
        $prices30d = [];

        foreach ($historyRows as $row) {
            $pid = (int) $row->product_id;
            $price = (int) $row->price_pkr;

            if (! isset($allStats[$pid])) {
                $allStats[$pid] = ['min' => $price, 'count' => 0];
            } else {
                $allStats[$pid]['min'] = min($allStats[$pid]['min'], $price);
            }
            $allStats[$pid]['count']++;

            if ($row->recorded_at !== null && $row->recorded_at->gte($cutoff30d)) {
                $prices30d[$pid][] = $price;
            }
        }

        foreach ($collection as $product) {
            $pid = (int) $product->id;
            $listings = $product->listings;
            $currentMin = (int) round((float) ($listings->min('normalized_price_pkr') ?? $product->current_min_price_pkr ?? 0));
            $highestOffer = (float) ($listings->max('normalized_price_pkr') ?? $currentMin);
            $spreadSavings = max(0.0, $highestOffer - $currentMin);

            $stats = $allStats[$pid] ?? ['min' => null, 'count' => 0];
            $median30d = $this->median($prices30d[$pid] ?? []);

            $isAllTimeLow = $stats['count'] >= 2
                && $currentMin > 0
                && $stats['min'] !== null
                && $currentMin <= $stats['min'];

            $isInflated = $product->hasPriceDrop()
                && $median30d !== null
                && $median30d > 0
                && $currentMin > $median30d;

            $score = $this->computeDealScore(
                product: $product,
                currentMinPkr: $currentMin,
                median30d: $median30d,
                isAllTimeLow: $isAllTimeLow,
                isInflatedDiscount: $isInflated,
                spreadSavings: $spreadSavings,
                highestOffer: $highestOffer,
            );

            $product->setAttribute('deal_quality_score', $score);
            $product->setAttribute('is_all_time_low', $isAllTimeLow);
            $product->setAttribute('is_inflated_discount', $isInflated);
        }
    }

    public function computeDealScore(
        Product $product,
        int $currentMinPkr,
        ?float $median30d,
        bool $isAllTimeLow,
        bool $isInflatedDiscount,
        float $spreadSavings,
        float $highestOffer,
    ): int {
        $score = 20.0;

        // 1. Verified recent drop percentage (up to 40 pts).
        if ($product->hasPriceDrop() && $product->previous_min_price_pkr > 0) {
            $dropPct = (($product->previous_min_price_pkr - $currentMinPkr) / $product->previous_min_price_pkr) * 100;
            $score += min(40.0, ($dropPct / 25.0) * 40.0);
        }

        // 2. Multi-store spread percentage & absolute savings (up to 25 pts).
        if ($highestOffer > 0 && $spreadSavings > 0) {
            $spreadPct = ($spreadSavings / $highestOffer) * 100;
            $score += min(18.0, ($spreadPct / 20.0) * 18.0);
            $score += min(7.0, ($spreadSavings / 15000.0) * 7.0);
        }

        // 3. Historical value proximity (up to 15 pts ATL/below-median, or penalty for inflated drop).
        if ($isAllTimeLow) {
            $score += 15.0;
        } elseif ($median30d !== null && $median30d > 0 && $currentMinPkr <= $median30d) {
            $discountBelowMedian = (($median30d - $currentMinPkr) / $median30d) * 100;
            $score += min(12.0, 4.0 + $discountBelowMedian);
        }

        if ($isInflatedDiscount) {
            $score -= 25.0;
        }

        return (int) max(0, min(100, round($score)));
    }

    /**
     * Compute statistical median of numeric values, or null if empty.
     *
     * @param  list<int|float>  $values
     */
    private function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values, SORT_NUMERIC);
        $count = count($values);
        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return (float) $values[$mid];
        }

        return round(($values[$mid - 1] + $values[$mid]) / 2, 2);
    }
}
