<?php

namespace App\Domain\Commerce\States;

class CancelledOrderState extends AbstractOrderState
{
    public function key(): string
    {
        return 'cancelled';
    }

    public function label(): string
    {
        return 'Cancelled';
    }

    public function badgeClasses(): string
    {
        return 'bg-rose-100 text-rose-800 border border-rose-200';
    }

    public function allowedTransitions(): array
    {
        return ['pending'];
    }
}
