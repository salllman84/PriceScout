<?php

namespace App\Domain\System;

use App\Models\PriceReport;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Safely prunes aged raw telemetry in batched chunks without ever deleting
 * immutable audit_logs, billable click revenue events, or active catalog records.
 */
class TelemetryPrunerService
{
    private const CHUNK_SIZE = 1000;

    /**
     * @return array{
     *     days: int,
     *     search_logs: int,
     *     comparison_logs: int,
     *     outbound_click_events: int,
     *     price_reports: int,
     *     total: int
     * }
     */
    public function prune(int $days = 90): array
    {
        $days = max(1, $days);
        $cutoff = now()->subDays($days);

        $searchLogs = $this->deleteInChunks('search_logs', fn (Builder $q) => $q->where('created_at', '<', $cutoff));
        $comparisonLogs = $this->deleteInChunks('comparison_logs', fn (Builder $q) => $q->where('created_at', '<', $cutoff));
        $nonBillableClicks = $this->deleteInChunks(
            'outbound_click_events',
            fn (Builder $q) => $q->where('is_valid_billable', false)->where('clicked_at', '<', $cutoff)
        );
        $closedReports = $this->deleteInChunks('price_reports', function (Builder $q) use ($cutoff): void {
            $q->whereIn('status', [PriceReport::STATUS_RESOLVED, PriceReport::STATUS_DISMISSED])
                ->where(function (Builder $inner) use ($cutoff): void {
                    $inner->where('resolved_at', '<', $cutoff)
                        ->orWhere(function (Builder $nullResolved) use ($cutoff): void {
                            $nullResolved->whereNull('resolved_at')->where('updated_at', '<', $cutoff);
                        });
                });
        });

        return [
            'days' => $days,
            'search_logs' => $searchLogs,
            'comparison_logs' => $comparisonLogs,
            'outbound_click_events' => $nonBillableClicks,
            'price_reports' => $closedReports,
            'total' => $searchLogs + $comparisonLogs + $nonBillableClicks + $closedReports,
        ];
    }

    /**
     * @param  callable(Builder): void  $applyFilter
     */
    private function deleteInChunks(string $table, callable $applyFilter): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $deletedTotal = 0;

        while (true) {
            $query = DB::table($table);
            $applyFilter($query);
            $ids = $query->limit(self::CHUNK_SIZE)->pluck('id')->all();

            if ($ids === []) {
                break;
            }

            $deleted = DB::table($table)->whereIn('id', $ids)->delete();
            $deletedTotal += (int) $deleted;

            if (count($ids) < self::CHUNK_SIZE) {
                break;
            }
        }

        return $deletedTotal;
    }
}
