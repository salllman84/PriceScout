<?php

namespace App\Domain\Reports\States;

class OpenReportState extends AbstractReportState
{
    public function key(): string
    {
        return 'open';
    }

    public function label(): string
    {
        return 'Open';
    }

    public function badgeClasses(): string
    {
        return 'bg-amber-100 text-amber-800 border border-amber-200';
    }

    public function allowedTransitions(): array
    {
        return ['in_review', 'resolved', 'dismissed'];
    }
}
