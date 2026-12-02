<?php

namespace App\Domain\Partners\States;

/**
 * State Pattern contract governing merchant partner lead lifecycle states and allowed transitions.
 */
interface LeadStateInterface
{
    public function key(): string;

    public function label(): string;

    public function badgeClasses(): string;

    /**
     * @return list<string>
     */
    public function allowedTransitions(): array;

    public function canTransitionTo(string $target): bool;
}
