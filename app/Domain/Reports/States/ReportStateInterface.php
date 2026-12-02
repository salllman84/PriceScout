<?php

namespace App\Domain\Reports\States;

/**
 * State Pattern contract governing shopper PriceReport moderation ticket lifecycle.
 */
interface ReportStateInterface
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
