<?php

namespace App\Domain\Partners\States;

class DeclinedLeadState extends AbstractLeadState
{
    public function key(): string
    {
        return 'declined';
    }

    public function label(): string
    {
        return 'Declined';
    }

    public function badgeClasses(): string
    {
        return 'bg-rose-100 text-rose-800 border border-rose-200';
    }

    public function allowedTransitions(): array
    {
        return ['contacted'];
    }
}
