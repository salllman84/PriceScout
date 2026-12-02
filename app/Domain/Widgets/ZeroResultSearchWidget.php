<?php

namespace App\Domain\Widgets;

use App\Models\SearchLog;
use App\Models\SearchSynonym;
use Illuminate\Support\Facades\DB;

/**
 * Surfaces recent zero-result shopper search queries so marketing & catalog teams
 * can spot demand gaps and configure search synonyms without touching dashboard controllers.
 */
class ZeroResultSearchWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'zero_result_searches';
    }

    public function title(): string
    {
        return 'Zero-Result Shopper Demand (14d)';
    }

    public function requiredPermission(): string
    {
        return 'search.view';
    }

    public function priority(): int
    {
        return 45;
    }

    public function resolveData(): array
    {
        $cutoff = now()->subDays(14);

        $total14d = SearchLog::query()
            ->where('created_at', '>=', $cutoff)
            ->count();

        $zero14d = SearchLog::query()
            ->where('created_at', '>=', $cutoff)
            ->where('results_count', 0)
            ->count();

        $activeSynonyms = SearchSynonym::query()
            ->where('is_active', true)
            ->count();

        $topMissed = DB::table('search_logs')
            ->selectRaw('normalized_query, COUNT(*) as search_count, MAX(created_at) as last_seen')
            ->where('created_at', '>=', $cutoff)
            ->where('results_count', 0)
            ->where('normalized_query', '!=', '')
            ->groupBy('normalized_query')
            ->orderByDesc('search_count')
            ->orderByDesc('last_seen')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'query' => (string) $row->normalized_query,
                'count' => (int) $row->search_count,
                'last_seen' => (string) $row->last_seen,
            ])
            ->all();

        $zeroRate = $total14d > 0 ? round(($zero14d / $total14d) * 100, 1) : 0.0;

        return [
            'total_14d' => $total14d,
            'zero_14d' => $zero14d,
            'zero_rate_pct' => $zeroRate,
            'active_synonyms' => $activeSynonyms,
            'top_missed' => $topMissed,
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.zero-result-searches';
    }
}
