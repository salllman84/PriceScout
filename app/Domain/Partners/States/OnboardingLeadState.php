<?php

namespace App\Domain\Partners\States;

class OnboardingLeadState extends AbstractLeadState
{
    public function key(): string
    {
        return 'onboarding';
    }

    public function label(): string
    {
        return 'Onboarding';
    }

    public function badgeClasses(): string
    {
        return 'bg-amber-100 text-amber-900 border border-amber-200';
    }

    public function allowedTransitions(): array
    {
        return ['active', 'declined'];
    }
}
