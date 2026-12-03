<?php

namespace App\Domain\Pricing;

use App\Models\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Computes store-vs-store pricing competitiveness across active multi-store products
 * using a single batched query cached for 30 minutes (no N+1 queries).
 */
class CompetitorMatrixService
{
    public const CACHE_KEY = 'pricescout:competitor_matrix_v2';

    public const LEGACY_CACHE_KEY = 'pricescout:competitor_matrix';

    public const CACHE_TTL_MINUTES = 30;

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::LEGACY_CACHE_KEY);
    }

    /**
     * @return array{
     *     multi_store_products: int,
     *     store_rows: list<array{
     *         store: Store,
     *         competed_products: int,
     *         win_count: int,
     *         win_rate_pct: float,
     *         avg_delta_pkr: float,
     *         avg_delta_pct: float,
     *         top_department: ?string,
     *         top_department_label: string
     *     }>,
     *     department_leaders: list<array{
     *         department: string,
     *         label: string,
     *         multi_store_products: int,
     *         leader_store: ?Store,
     *         win_count: int,
     *         win_rate_pct: float
     *     }>
     * }
     */
    public function getMatrix(): array
    {
        // Cache strictly plain scalar arrays (zero Eloquent models) so serialized DB/Redis
        // cache entries work cleanly even when config/cache.php disables object unserialization.
        $raw = Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn (): array => $this->computeScalarMatrix()
        );

        return $this->hydrateMatrix($raw);
    }

    /**
     * Look up competitiveness benchmark metrics for one specific store from the cached matrix.
     *
     * @return array{
     *     competed_products: int,
     *     win_count: int,
     *     win_rate_pct: float,
     *     avg_delta_pkr: float,
     *     avg_delta_pct: float,
     *     top_department_label: string
     * }
     */
    public function getStoreSummary(int $storeId): array
    {
        $raw = Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn (): array => $this->computeScalarMatrix()
        );

        foreach ($raw['store_rows'] ?? [] as $row) {
            $sid = isset($row['store_id']) ? (int) $row['store_id'] : (int) ($row['store']?->id ?? 0);
            if ($sid === $storeId) {
                return [
                    'competed_products' => (int) ($row['competed_products'] ?? 0),
                    'win_count' => (int) ($row['win_count'] ?? 0),
                    'win_rate_pct' => (float) ($row['win_rate_pct'] ?? 0.0),
                    'avg_delta_pkr' => (float) ($row['avg_delta_pkr'] ?? 0.0),
                    'avg_delta_pct' => (float) ($row['avg_delta_pct'] ?? 0.0),
                    'top_department_label' => (string) ($row['top_department_label'] ?? 'N/A'),
                ];
            }
        }

        return [
            'competed_products' => 0,
            'win_count' => 0,
            'win_rate_pct' => 0.0,
            'avg_delta_pkr' => 0.0,
            'avg_delta_pct' => 0.0,
            'top_department_label' => 'N/A',
        ];
    }

    /**
     * Execute batched aggregation cleanly without N+1 queries and return strictly
     * scalar arrays (no Eloquent model instances) so DB/Redis cache serialization succeeds.
     *
     * @return array<string, mixed>
     */
    private function computeScalarMatrix(): array
    {
        $stores = Store::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $rows = DB::table('store_listings as sl')
            ->join('stores as st', 'st.id', '=', 'sl.store_id')
            ->join('products as p', 'p.id', '=', 'sl.product_id')
            ->where('sl.is_active', true)
            ->where('st.is_active', true)
            ->whereNotNull('sl.product_id')
            ->select([
                'sl.product_id',
                'sl.store_id',
                'sl.normalized_price_pkr',
                'p.department',
            ])
            ->get();

        $storePricesByProduct = [];
        $departmentByProduct = [];

        foreach ($rows as $row) {
            $pid = (int) $row->product_id;
            $sid = (int) $row->store_id;
            $price = round((float) $row->normalized_price_pkr, 2);

            if (! isset($storePricesByProduct[$pid][$sid]) || $price < $storePricesByProduct[$pid][$sid]) {
                $storePricesByProduct[$pid][$sid] = $price;
            }

            if (! isset($departmentByProduct[$pid]) && is_string($row->department) && $row->department !== '') {
                $departmentByProduct[$pid] = $row->department;
            }
        }

        $competed = [];
        $wins = [];
        $deltaPkrSum = [];
        $deltaPctSum = [];
        $deptWinsByStore = [];
        $deptProductsCount = [];
        $deptStoreStats = [];
        $multiStoreTotal = 0;

        foreach ($storePricesByProduct as $pid => $pricesByStore) {
            if (count($pricesByStore) < 2) {
                continue;
            }

            $multiStoreTotal++;
            $cheapest = min($pricesByStore);
            $dept = $departmentByProduct[$pid] ?? 'other';
            $deptProductsCount[$dept] = ($deptProductsCount[$dept] ?? 0) + 1;

            foreach ($pricesByStore as $sid => $price) {
                $competed[$sid] = ($competed[$sid] ?? 0) + 1;
                $deptStoreStats[$dept][$sid]['competed'] = ($deptStoreStats[$dept][$sid]['competed'] ?? 0) + 1;

                $deltaPkr = max(0.0, $price - $cheapest);
                $deltaPct = $cheapest > 0 ? ($deltaPkr / $cheapest) * 100 : 0.0;

                $deltaPkrSum[$sid] = ($deltaPkrSum[$sid] ?? 0.0) + $deltaPkr;
                $deltaPctSum[$sid] = ($deltaPctSum[$sid] ?? 0.0) + $deltaPct;

                if ($price <= $cheapest + 0.01) {
                    $wins[$sid] = ($wins[$sid] ?? 0) + 1;
                    $deptWinsByStore[$sid][$dept] = ($deptWinsByStore[$sid][$dept] ?? 0) + 1;
                    $deptStoreStats[$dept][$sid]['wins'] = ($deptStoreStats[$dept][$sid]['wins'] ?? 0) + 1;
                }
            }
        }

        $departmentsConfig = config('categories.departments', []);
        $storeRows = [];

        foreach ($stores as $sid => $store) {
            $storeCompeted = (int) ($competed[$sid] ?? 0);
            $storeWins = (int) ($wins[$sid] ?? 0);
            $winRate = $storeCompeted > 0 ? round(($storeWins / $storeCompeted) * 100, 1) : 0.0;
            $avgDeltaPkr = $storeCompeted > 0 ? round(($deltaPkrSum[$sid] ?? 0.0) / $storeCompeted, 0) : 0.0;
            $avgDeltaPct = $storeCompeted > 0 ? round(($deltaPctSum[$sid] ?? 0.0) / $storeCompeted, 1) : 0.0;

            $topDept = null;
            if (! empty($deptWinsByStore[$sid])) {
                arsort($deptWinsByStore[$sid]);
                $topDept = (string) array_key_first($deptWinsByStore[$sid]);
            }

            $topDeptLabel = $topDept !== null
                ? ($departmentsConfig[$topDept]['label'] ?? ucfirst(str_replace('-', ' ', $topDept)))
                : 'N/A';

            $storeRows[] = [
                'store_id' => (int) $store->id,
                'competed_products' => $storeCompeted,
                'win_count' => $storeWins,
                'win_rate_pct' => $winRate,
                'avg_delta_pkr' => $avgDeltaPkr,
                'avg_delta_pct' => $avgDeltaPct,
                'top_department' => $topDept,
                'top_department_label' => $topDeptLabel,
            ];
        }

        usort($storeRows, function (array $a, array $b): int {
            return $b['win_count'] <=> $a['win_count']
                ?: ($b['win_rate_pct'] <=> $a['win_rate_pct'])
                ?: ($a['avg_delta_pct'] <=> $b['avg_delta_pct']);
        });

        $departmentLeaders = [];
        foreach ($departmentsConfig as $deptSlug => $meta) {
            $stats = $deptStoreStats[$deptSlug] ?? [];
            $bestSid = null;
            $bestWins = -1;
            $bestRate = -1.0;

            foreach ($stats as $sid => $pair) {
                $w = (int) ($pair['wins'] ?? 0);
                $c = (int) ($pair['competed'] ?? 0);
                $r = $c > 0 ? round(($w / $c) * 100, 1) : 0.0;

                if ($w > $bestWins || ($w === $bestWins && $r > $bestRate)) {
                    $bestWins = $w;
                    $bestRate = $r;
                    $bestSid = (int) $sid;
                }
            }

            $departmentLeaders[] = [
                'department' => $deptSlug,
                'label' => $meta['label'],
                'multi_store_products' => (int) ($deptProductsCount[$deptSlug] ?? 0),
                'leader_store_id' => $bestSid,
                'win_count' => max(0, $bestWins),
                'win_rate_pct' => max(0.0, $bestRate),
            ];
        }

        return [
            'multi_store_products' => $multiStoreTotal,
            'store_rows' => $storeRows,
            'department_leaders' => $departmentLeaders,
        ];
    }

    /**
     * Hydrate cached scalar matrix rows with live Store Eloquent models in one small query.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function hydrateMatrix(array $raw): array
    {
        $storesById = Store::query()
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'currency', 'logo_path', 'is_active'])
            ->keyBy('id');

        $hydratedStoreRows = [];
        foreach (($raw['store_rows'] ?? []) as $row) {
            $sid = isset($row['store_id']) ? (int) $row['store_id'] : null;
            $store = $sid !== null ? $storesById->get($sid) : null;
            if ($store === null) {
                continue;
            }

            $hydratedStoreRows[] = [
                'store' => $store,
                'competed_products' => (int) ($row['competed_products'] ?? 0),
                'win_count' => (int) ($row['win_count'] ?? 0),
                'win_rate_pct' => (float) ($row['win_rate_pct'] ?? 0.0),
                'avg_delta_pkr' => (float) ($row['avg_delta_pkr'] ?? 0.0),
                'avg_delta_pct' => (float) ($row['avg_delta_pct'] ?? 0.0),
                'top_department' => $row['top_department'] ?? null,
                'top_department_label' => (string) ($row['top_department_label'] ?? 'N/A'),
            ];
        }

        $hydratedLeaders = [];
        foreach (($raw['department_leaders'] ?? []) as $deptRow) {
            $leaderSid = isset($deptRow['leader_store_id']) ? (int) $deptRow['leader_store_id'] : null;

            $hydratedLeaders[] = [
                'department' => (string) ($deptRow['department'] ?? ''),
                'label' => (string) ($deptRow['label'] ?? ''),
                'multi_store_products' => (int) ($deptRow['multi_store_products'] ?? 0),
                'leader_store' => $leaderSid !== null ? $storesById->get($leaderSid) : null,
                'win_count' => (int) ($deptRow['win_count'] ?? 0),
                'win_rate_pct' => (float) ($deptRow['win_rate_pct'] ?? 0.0),
            ];
        }

        return [
            'multi_store_products' => (int) ($raw['multi_store_products'] ?? 0),
            'store_rows' => $hydratedStoreRows,
            'department_leaders' => $hydratedLeaders,
        ];
    }
}
