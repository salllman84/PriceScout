<?php

namespace App\Domain\Pricing;

use App\Models\PriceHistory;
use Illuminate\Support\Carbon;

/**
 * Persists append-only historical price and stock snapshots in bulk batches
 * whenever a listing is new, its PKR price or stock state changes, or 24h has elapsed.
 */
class PriceHistoryRecorder
{
    private const BATCH_CHUNK_SIZE = 300;

    /**
     * Evaluate and insert new price history points for a store's scraped/stale batch.
     *
     * @param  list<array{store_listing_id: int, product_id: ?int, price_pkr: int, in_stock: bool}>  $candidates
     */
    public function recordBatch(array $candidates, ?Carbon $timestamp = null): int
    {
        if ($candidates === []) {
            return 0;
        }

        $now = $timestamp ?? now();
        $staleThreshold = $now->copy()->subHours(24);
        $deduped = [];

        foreach ($candidates as $candidate) {
            if ($candidate['price_pkr'] <= 0) {
                continue;
            }

            $deduped[(int) $candidate['store_listing_id']] = [
                'store_listing_id' => (int) $candidate['store_listing_id'],
                'product_id' => $candidate['product_id'] !== null ? (int) $candidate['product_id'] : null,
                'price_pkr' => (int) $candidate['price_pkr'],
                'in_stock' => (bool) $candidate['in_stock'],
            ];
        }

        if ($deduped === []) {
            return 0;
        }

        $listingIds = array_keys($deduped);
        $latestByListing = [];

        foreach (array_chunk($listingIds, self::BATCH_CHUNK_SIZE) as $idChunk) {
            $rows = PriceHistory::query()
                ->whereIn('id', function ($sub) use ($idChunk): void {
                    $sub->from('price_histories')
                        ->selectRaw('MAX(id)')
                        ->whereIn('store_listing_id', $idChunk)
                        ->groupBy('store_listing_id');
                })
                ->get(['store_listing_id', 'price_pkr', 'in_stock', 'recorded_at']);

            foreach ($rows as $row) {
                $latestByListing[(int) $row->store_listing_id] = $row;
            }
        }

        $toInsert = [];

        foreach ($deduped as $listingId => $item) {
            $prev = $latestByListing[$listingId] ?? null;

            $shouldRecord = $prev === null
                || (int) $prev->price_pkr !== $item['price_pkr']
                || (bool) $prev->in_stock !== $item['in_stock']
                || $prev->recorded_at === null
                || $prev->recorded_at->lt($staleThreshold);

            if (! $shouldRecord) {
                continue;
            }

            $toInsert[] = [
                'store_listing_id' => $listingId,
                'product_id' => $item['product_id'],
                'price_pkr' => $item['price_pkr'],
                'in_stock' => $item['in_stock'],
                'recorded_at' => $now,
            ];
        }

        foreach (array_chunk($toInsert, self::BATCH_CHUNK_SIZE) as $chunk) {
            PriceHistory::query()->insert($chunk);
        }

        return count($toInsert);
    }
}
