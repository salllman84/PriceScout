<?php

namespace App\Domain\Partners\States;

class ActivePartnerState extends AbstractLeadState
{
    public function key(): string
    {
        return 'active';
    }

    public function label(): string
    {
        return 'Active Partner';
    }

    public function badgeClasses(): string
    {
        return 'bg-emerald-100 text-emerald-800 border border-emerald-200';
    }

    public function allowedTransitions(): array
    {
        return ['declined'];
    }
}
