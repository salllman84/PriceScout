<?php

namespace App\Domain\Widgets;

use App\Models\OutboundClickEvent;
use App\Models\StoreListing;

/**
 * Displays today vs yesterday and 7d vs 30d billable click velocity alongside filtered bot/duplicate clicks.
 */
class ClickVelocityWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'click_velocity';
    }

    public function title(): string
    {
        return 'Referral Click Velocity & Bot Filtering';
    }

    public function requiredPermission(): string
    {
        return 'analytics.view';
    }

    public function priority(): int
    {
        return 20;
    }

    public function resolveData(): array
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $yesterdayStart = $now->copy()->subDay()->startOfDay();
        $yesterdayEnd = $yesterdayStart->copy()->endOfDay();

        $todayBillable = OutboundClickEvent::query()
            ->where('is_valid_billable', true)
            ->where('clicked_at', '>=', $todayStart)
            ->count();

        $yesterdayBillable = OutboundClickEvent::query()
            ->where('is_valid_billable', true)
            ->whereBetween('clicked_at', [$yesterdayStart, $yesterdayEnd])
            ->count();

        $billable7d = OutboundClickEvent::query()
            ->where('is_valid_billable', true)
            ->where('clicked_at', '>=', $now->copy()->subDays(7))
            ->count();

        $prior7d = OutboundClickEvent::query()
            ->where('is_valid_billable', true)
            ->whereBetween('clicked_at', [$now->copy()->subDays(14), $now->copy()->subDays(7)])
            ->count();

        $billable30d = OutboundClickEvent::query()
            ->where('is_valid_billable', true)
            ->where('clicked_at', '>=', $now->copy()->subDays(30))
            ->count();

        $filteredBots30d = OutboundClickEvent::query()
            ->where('is_valid_billable', false)
            ->where('clicked_at', '>=', $now->copy()->subDays(30))
            ->count();

        $trendPercent = $prior7d > 0
            ? round((($billable7d - $prior7d) / $prior7d) * 100, 1)
            : ($billable7d > 0 ? 100.0 : 0.0);

        $dailyRows = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = $now->copy()->subDays($i)->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $count = OutboundClickEvent::query()
                ->where('is_valid_billable', true)
                ->whereBetween('clicked_at', [$dayStart, $dayEnd])
                ->count();

            $dailyRows[] = [
                'date' => $dayStart->format('M j'),
                'clicks' => $count,
            ];
        }

        return [
            'today_billable' => $todayBillable,
            'yesterday_billable' => $yesterdayBillable,
            'billable_7d' => $billable7d,
            'billable_30d' => $billable30d,
            'filtered_bot_clicks_30d' => $filteredBots30d,
            'all_time_billable' => (int) StoreListing::sum('outbound_clicks'),
            'trend_percent' => $trendPercent,
            'daily_rows' => $dailyRows,
            'max_daily_clicks' => max(1, max(array_column($dailyRows, 'clicks'))),
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.click-velocity';
    }
}
