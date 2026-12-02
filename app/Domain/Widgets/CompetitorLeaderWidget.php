<?php

namespace App\Domain\Widgets;

use App\Domain\Pricing\CompetitorMatrixService;

/**
 * Surfaces store price competitiveness leaders & department win rates polymorphically
 * via DashboardWidgetRegistry (zero edits needed to AdminDashboardController).
 */
class CompetitorLeaderWidget extends AbstractDashboardWidget
{
    public function __construct(
        private readonly CompetitorMatrixService $matrixService,
    ) {}

    public function key(): string
    {
        return 'competitor_leader';
    }

    public function title(): string
    {
        return 'Competitor Price-Gap & Win-Rate Leaders';
    }

    public function requiredPermission(): string
    {
        return 'analytics.view';
    }

    public function priority(): int
    {
        return 35;
    }

    public function resolveData(): array
    {
        $matrix = $this->matrixService->getMatrix();

        return [
            'multi_store_products' => $matrix['multi_store_products'],
            'top_stores' => array_slice(
                array_values(array_filter($matrix['store_rows'], fn (array $r): bool => $r['competed_products'] > 0)),
                0,
                5
            ),
            'department_leaders' => $matrix['department_leaders'],
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.competitor-leader';
    }
}
