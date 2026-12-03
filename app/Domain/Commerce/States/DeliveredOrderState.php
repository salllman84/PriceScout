<?php

namespace App\Domain\Commerce\States;

class DeliveredOrderState extends AbstractOrderState
{
    public function key(): string
    {
        return 'delivered';
    }

    public function label(): string
    {
        return 'Delivered';
    }

    public function badgeClasses(): string
    {
        return 'bg-emerald-100 text-emerald-800 border border-emerald-200';
    }

    public function allowedTransitions(): array
    {
        return [];
    }
}
