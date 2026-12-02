<?php

namespace App\Domain\Widgets;

use App\Models\PriceReport;

/**
 * Displays open shopper-submitted price & broken-link reports needing triage.
 */
class OpenReportsQueueWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'open_reports_queue';
    }

    public function title(): string
    {
        return 'Open Price Reports Queue';
    }

    public function requiredPermission(): string
    {
        return 'reports.view';
    }

    public function priority(): int
    {
        return 40;
    }

    public function resolveData(): array
    {
        $openCount = PriceReport::query()
            ->where('status', PriceReport::STATUS_OPEN)
            ->count();

        $reports = PriceReport::query()
            ->with([
                'product:id,slug,normalized_title,brand,model_number',
                'listing:id,store_id,normalized_price_pkr',
                'listing.store:id,name,slug',
            ])
            ->where('status', PriceReport::STATUS_OPEN)
            ->latest()
            ->limit(5)
            ->get();

        return [
            'open_count' => $openCount,
            'reports' => $reports,
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.open-reports-queue';
    }
}
