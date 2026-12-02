<?php

namespace App\Domain\Reports\States;

class InReviewReportState extends AbstractReportState
{
    public function key(): string
    {
        return 'in_review';
    }

    public function label(): string
    {
        return 'In Review';
    }

    public function badgeClasses(): string
    {
        return 'bg-indigo-100 text-indigo-800 border border-indigo-200';
    }

    public function allowedTransitions(): array
    {
        return ['resolved', 'dismissed', 'open'];
    }
}
