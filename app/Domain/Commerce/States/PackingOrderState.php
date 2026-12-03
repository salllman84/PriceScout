<?php

namespace App\Domain\Commerce\States;

class PackingOrderState extends AbstractOrderState
{
    public function key(): string
    {
        return 'packing';
    }

    public function label(): string
    {
        return 'Packing at Warehouse';
    }

    public function badgeClasses(): string
    {
        return 'bg-indigo-100 text-indigo-800 border border-indigo-200';
    }

    public function allowedTransitions(): array
    {
        return ['dispatched', 'cancelled'];
    }
}
