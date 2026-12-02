<?php

namespace App\Domain\Partners\States;

class ContactedLeadState extends AbstractLeadState
{
    public function key(): string
    {
        return 'contacted';
    }

    public function label(): string
    {
        return 'Contacted';
    }

    public function badgeClasses(): string
    {
        return 'bg-indigo-100 text-indigo-800 border border-indigo-200';
    }

    public function allowedTransitions(): array
    {
        return ['onboarding', 'declined'];
    }
}
