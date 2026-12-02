<?php

namespace App\Domain\Reports\States;

class DismissedReportState extends AbstractReportState
{
    public function key(): string
    {
        return 'dismissed';
    }

    public function label(): string
    {
        return 'Dismissed';
    }

    public function badgeClasses(): string
    {
        return 'bg-slate-100 text-slate-700 border border-slate-200';
    }

    public function allowedTransitions(): array
    {
        return ['open'];
    }
}
