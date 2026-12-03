<?php

namespace App\Domain\Commerce\States;

class DispatchedOrderState extends AbstractOrderState
{
    public function key(): string
    {
        return 'dispatched';
    }

    public function label(): string
    {
        return 'Dispatched with Courier';
    }

    public function badgeClasses(): string
    {
        return 'bg-violet-100 text-violet-800 border border-violet-200';
    }

    public function allowedTransitions(): array
    {
        return ['delivered'];
    }
}
