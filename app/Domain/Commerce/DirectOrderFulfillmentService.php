<?php

namespace App\Domain\Commerce;

use App\Domain\Commerce\Exceptions\InsufficientStockException;
use App\Domain\Commerce\States\InvalidOrderTransitionException;
use App\Domain\Commerce\States\OrderStateFactory;
use App\Models\DirectOrder;
use App\Models\DirectProduct;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Enforces DirectOrder State Machine transitions, atomic warehouse stock restoration
 * on cancellation, payment/courier updates, and PriceScout Direct comparison re-sync.
 */
class DirectOrderFulfillmentService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly DirectCatalogSyncService $catalogSync,
    ) {}

    /**
     * Transition an order cleanly via OrderStateInterface and restore inventory on cancellation.
     *
     * @param  array{
     *     courier_name?: ?string,
     *     tracking_number?: ?string,
     *     payment_status?: ?string,
     *     internal_notes?: ?string
     * }  $meta
     *
     * @throws InvalidOrderTransitionException
     */
    public function transition(
        DirectOrder $order,
        string $targetStatus,
        User $actor,
        array $meta = [],
        ?Request $request = null,
    ): DirectOrder {
        $targetKey = strtolower(trim($targetStatus));
        OrderStateFactory::make($targetKey);

        $restockedProductIds = [];

        $updatedOrder = DB::transaction(function () use ($order, $targetKey, $actor, $meta, $request, &$restockedProductIds): DirectOrder {
            /** @var DirectOrder $locked */
            $locked = DirectOrder::query()
                ->with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentState = $locked->state();
            $previousStatus = $currentState->key();

            if (! $currentState->canTransitionTo($targetKey)) {
                throw new InvalidOrderTransitionException($previousStatus, $targetKey);
            }

            $before = [
                'status' => $previousStatus,
                'payment_status' => $locked->payment_status,
                'courier_name' => $locked->courier_name,
                'tracking_number' => $locked->tracking_number,
                'internal_notes' => $locked->internal_notes,
            ];

            $updates = ['status' => $targetKey];

            if (array_key_exists('courier_name', $meta) && filled($meta['courier_name'])) {
                $updates['courier_name'] = trim((string) $meta['courier_name']);
            }
            if (array_key_exists('tracking_number', $meta) && filled($meta['tracking_number'])) {
                $updates['tracking_number'] = trim((string) $meta['tracking_number']);
            }
            if (
                array_key_exists('payment_status', $meta)
                && filled($meta['payment_status'])
                && array_key_exists($meta['payment_status'], DirectOrder::PAYMENT_STATUSES)
            ) {
                $updates['payment_status'] = $meta['payment_status'];
            }
            if (array_key_exists('internal_notes', $meta) && filled($meta['internal_notes'])) {
                $updates['internal_notes'] = trim((string) $meta['internal_notes']);
            }

            if ($targetKey === DirectOrder::STATUS_CANCELLED && $previousStatus !== DirectOrder::STATUS_CANCELLED) {
                $qtyByProduct = $this->aggregateProductQuantities($locked);
                if ($qtyByProduct !== []) {
                    $lockedProducts = DirectProduct::query()
                        ->whereIn('id', array_keys($qtyByProduct))
                        ->orderBy('id', 'asc')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($qtyByProduct as $productId => $qty) {
                        $lockedProduct = $lockedProducts->get($productId);
                        if ($lockedProduct instanceof DirectProduct) {
                            $lockedProduct->increment('stock_qty', $qty);
                            $restockedProductIds[] = $productId;
                        }
                    }
                }
            } elseif ($previousStatus === DirectOrder::STATUS_CANCELLED && $targetKey === DirectOrder::STATUS_PENDING) {
                $qtyByProduct = $this->aggregateProductQuantities($locked);
                if ($qtyByProduct !== []) {
                    $lockedProducts = DirectProduct::query()
                        ->whereIn('id', array_keys($qtyByProduct))
                        ->orderBy('id', 'asc')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    // Validate stock across EVERY SKU before deducting any inventory
                    foreach ($qtyByProduct as $productId => $qty) {
                        $lockedProduct = $lockedProducts->get($productId);
                        if (! $lockedProduct instanceof DirectProduct || (int) $lockedProduct->stock_qty < $qty) {
                            $available = $lockedProduct instanceof DirectProduct ? (int) $lockedProduct->stock_qty : 0;
                            $skuLabel = $lockedProduct instanceof DirectProduct
                                ? $lockedProduct->sku
                                : ((string) $locked->items->firstWhere('direct_product_id', $productId)?->sku_snapshot ?: 'cable SKU');
                            throw new InsufficientStockException(
                                "Cannot restore order {$locked->order_number}: {$skuLabel} requires {$qty} pcs, but only {$available} pcs remain in stock."
                            );
                        }
                    }

                    foreach ($qtyByProduct as $productId => $qty) {
                        $lockedProduct = $lockedProducts->get($productId);
                        if ($lockedProduct instanceof DirectProduct) {
                            $lockedProduct->decrement('stock_qty', $qty);
                            $restockedProductIds[] = $productId;
                        }
                    }
                }
            }

            $locked->update($updates);
            $locked->refresh();

            $auditAction = ($previousStatus === DirectOrder::STATUS_CANCELLED && $targetKey === DirectOrder::STATUS_PENDING)
                ? 'direct_order.restored'
                : 'direct_order.transition';

            $this->auditLogger->log(
                actor: $actor,
                action: $auditAction,
                target: $locked,
                before: $before,
                after: [
                    'status' => $locked->status,
                    'payment_status' => $locked->payment_status,
                    'courier_name' => $locked->courier_name,
                    'tracking_number' => $locked->tracking_number,
                    'internal_notes' => $locked->internal_notes,
                    'restocked_product_ids' => $restockedProductIds,
                ],
                request: $request,
            );

            return $locked;
        });

        if ($restockedProductIds !== []) {
            DirectProduct::query()
                ->whereIn('id', array_unique($restockedProductIds))
                ->get()
                ->each(fn (DirectProduct $p) => $this->catalogSync->syncProduct($p));
        }

        return $updatedOrder;
    }

    /**
     * Update payment status, courier, tracking #, or warehouse notes without altering order state.
     *
     * @param  array{
     *     payment_status: string,
     *     courier_name?: ?string,
     *     tracking_number?: ?string,
     *     internal_notes?: ?string
     * }  $data
     */
    public function updatePaymentAndShipping(
        DirectOrder $order,
        array $data,
        User $actor,
        ?Request $request = null,
    ): DirectOrder {
        $before = [
            'payment_status' => $order->payment_status,
            'courier_name' => $order->courier_name,
            'tracking_number' => $order->tracking_number,
            'internal_notes' => $order->internal_notes,
        ];

        $order->update([
            'payment_status' => $data['payment_status'],
            'courier_name' => filled($data['courier_name'] ?? null) ? trim((string) $data['courier_name']) : null,
            'tracking_number' => filled($data['tracking_number'] ?? null) ? trim((string) $data['tracking_number']) : null,
            'internal_notes' => filled($data['internal_notes'] ?? null) ? trim((string) $data['internal_notes']) : null,
        ]);

        $order->refresh();

        $this->auditLogger->log(
            actor: $actor,
            action: 'direct_order.updated',
            target: $order,
            before: $before,
            after: [
                'payment_status' => $order->payment_status,
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'internal_notes' => $order->internal_notes,
            ],
            request: $request,
        );

        return $order;
    }

    /**
     * Aggregate line item quantities grouped by direct_product_id in ascending primary key order.
     *
     * @return array<int, int>
     */
    private function aggregateProductQuantities(DirectOrder $order): array
    {
        $totals = [];
        foreach ($order->items as $item) {
            if ($item->direct_product_id === null || $item->quantity <= 0) {
                continue;
            }
            $id = (int) $item->direct_product_id;
            $totals[$id] = ($totals[$id] ?? 0) + (int) $item->quantity;
        }

        ksort($totals, SORT_NUMERIC);

        return $totals;
    }
}
