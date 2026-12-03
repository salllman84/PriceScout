<?php

namespace App\Domain\Commerce\States;

use InvalidArgumentException;

/**
 * Resolves DirectOrder status strings into concrete OrderStateInterface implementations.
 */
final class OrderStateFactory
{
    public static function make(string $status): OrderStateInterface
    {
        return match (strtolower(trim($status))) {
            'pending' => new PendingOrderState(),
            'confirmed' => new ConfirmedOrderState(),
            'packing', 'packed' => new PackingOrderState(),
            'dispatched' => new DispatchedOrderState(),
            'delivered' => new DeliveredOrderState(),
            'cancelled' => new CancelledOrderState(),
            default => throw new InvalidArgumentException("Unknown direct order state: {$status}"),
        };
    }

    /**
     * @return list<OrderStateInterface>
     */
    public static function allStates(): array
    {
        return [
            new PendingOrderState(),
            new ConfirmedOrderState(),
            new PackingOrderState(),
            new DispatchedOrderState(),
            new DeliveredOrderState(),
            new CancelledOrderState(),
        ];
    }
}
