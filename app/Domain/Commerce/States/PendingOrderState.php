<?php

namespace App\Domain\Commerce\States;

class PendingOrderState extends AbstractOrderState
{
    public function key(): string
    {
        return 'pending';
    }

    public function label(): string
    {
        return 'Pending Confirmation';
    }

    public function badgeClasses(): string
    {
        return 'bg-amber-100 text-amber-800 border border-amber-200';
    }

    public function allowedTransitions(): array
    {
        return ['confirmed', 'cancelled'];
    }
}
