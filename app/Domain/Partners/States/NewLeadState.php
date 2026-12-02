<?php

namespace App\Domain\Partners\States;

class NewLeadState extends AbstractLeadState
{
    public function key(): string
    {
        return 'new';
    }

    public function label(): string
    {
        return 'New Lead';
    }

    public function badgeClasses(): string
    {
        return 'bg-sky-100 text-sky-800 border border-sky-200';
    }

    public function allowedTransitions(): array
    {
        return ['contacted', 'declined'];
    }
}
