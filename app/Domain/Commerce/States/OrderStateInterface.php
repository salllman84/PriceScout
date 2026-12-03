<?php

namespace App\Domain\Commerce\States;

/**
 * State Pattern contract governing first-party direct cable order fulfillment lifecycle.
 */
interface OrderStateInterface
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
