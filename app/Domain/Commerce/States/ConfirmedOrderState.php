<?php

namespace App\Domain\Commerce\States;

class ConfirmedOrderState extends AbstractOrderState
{
    public function key(): string
    {
        return 'confirmed';
    }

    public function label(): string
    {
        return 'Confirmed';
    }

    public function badgeClasses(): string
    {
        return 'bg-sky-100 text-sky-800 border border-sky-200';
    }

    public function allowedTransitions(): array
    {
        return ['packing', 'cancelled'];
    }
}
