<?php

namespace App\Domain\Reports\States;

class ResolvedReportState extends AbstractReportState
{
    public function key(): string
    {
        return 'resolved';
    }

    public function label(): string
    {
        return 'Resolved';
    }

    public function badgeClasses(): string
    {
        return 'bg-emerald-100 text-emerald-800 border border-emerald-200';
    }

    public function allowedTransitions(): array
    {
        return ['open'];
    }
}
