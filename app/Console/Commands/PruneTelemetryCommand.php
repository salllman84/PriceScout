<?php

namespace App\Console\Commands;

use App\Domain\System\TelemetryPrunerService;
use Illuminate\Console\Command;

class PruneTelemetryCommand extends Command
{
    protected $signature = 'pricescout:prune-telemetry {--days=90 : Retain raw telemetry from the last N days}';

    protected $description = 'Safely prune aged raw telemetry in batches while preserving audit logs and billable click revenue';

    public function handle(TelemetryPrunerService $pruner): int
    {
        $days = max(1, (int) $this->option('days'));
        $result = $pruner->prune($days);

        $this->info(sprintf(
            'Pruned %d rows older than %d days (search=%d, comparisons=%d, non_billable_clicks=%d, closed_reports=%d).',
            $result['total'],
            $result['days'],
            $result['search_logs'],
            $result['comparison_logs'],
            $result['outbound_click_events'],
            $result['price_reports']
        ));

        return self::SUCCESS;
    }
}
