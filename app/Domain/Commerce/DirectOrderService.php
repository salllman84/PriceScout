<?php

namespace App\Domain\Commerce;

use App\Domain\Commerce\Exceptions\InsufficientStockException;
use App\Domain\Commerce\Exceptions\InvalidPaymentMethodException;
use App\Domain\Commerce\Exceptions\OrderRateLimitException;
use App\Domain\Commerce\Pricing\InvalidOrderQuantityException;
use App\Domain\Commerce\Pricing\PricingStrategyFactory;
use App\Domain\Webhooks\WebhookDispatcherService;
use App\Models\DirectOrder;
use App\Models\DirectOrderItem;
use App\Models\DirectProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transactional order placement (row-locked stock deduction & B2B payment rules)
 * and passwordless WhatsApp-verified order tracking.
 */
class DirectOrderService
{
    public const MAX_ORDER_QUANTITY = 50000;

    public const MAX_UNPAID_PENDING_PER_24H = 3;

    public const MAX_BAG_SKUS = 10;

    public function __construct(
        private readonly PricingStrategyFactory $pricingFactory,
        private ?WebhookDispatcherService $webhookDispatcher = null,
        private ?DirectCatalogSyncService $catalogSync = null,
    ) {}

    /**
     * Place a single-SKU direct wholesale, retail, or sample-pack order.
     *
     * @param  array{
     *     customer_name: string,
     *     shop_name?: string|null,
     *     phone_whatsapp: string,
     *     city: string,
     *     shipping_address: string,
     *     payment_method: string,
     *     customer_notes?: string|null
     * }  $customer
     *
     * @throws InvalidOrderQuantityException
     * @throws InsufficientStockException
     * @throws InvalidPaymentMethodException
     * @throws OrderRateLimitException
     */
    public function placeOrder(
        array $customer,
        DirectProduct $product,
        int $quantity,
        bool $isSamplePack = false,
    ): DirectOrder {
        return $this->placeMultiItemOrder($customer, [
            [
                'direct_product_id' => $product->id,
                'quantity' => $quantity,
                'is_sample_pack' => $isSamplePack,
            ],
        ]);
    }

    /**
     * Place a multi-SKU combined wholesale/retail order inside one deadlock-safe transaction
     * locking all cable SKUs in ascending primary key id order.
     *
     * @param  array{
     *     customer_name: string,
     *     shop_name?: string|null,
     *     phone_whatsapp: string,
     *     city: string,
     *     shipping_address: string,
     *     payment_method: string,
     *     customer_notes?: string|null
     * }  $customer
     * @param  list<array{direct_product_id: int|string, quantity: int|string, is_sample_pack?: bool|int|string|null}>  $requestedItems
     *
     * @throws InvalidOrderQuantityException
     * @throws InsufficientStockException
     * @throws InvalidPaymentMethodException
     * @throws OrderRateLimitException
     */
    public function placeMultiItemOrder(
        array $customer,
        array $requestedItems,
    ): DirectOrder {
        $paymentMethod = strtolower(trim((string) ($customer['payment_method'] ?? '')));

        if (! array_key_exists($paymentMethod, DirectOrder::PAYMENT_METHODS)) {
            throw new InvalidPaymentMethodException('Selected payment method is not supported.');
        }

        $consolidated = $this->consolidateRequestedItems($requestedItems);
        $sortedProductIds = array_keys($consolidated);
        sort($sortedProductIds, SORT_NUMERIC);

        $normalizedCustomerPhone = $this->normalizePhone((string) ($customer['phone_whatsapp'] ?? ''));

        $order = DB::transaction(function () use ($customer, $consolidated, $sortedProductIds, $paymentMethod, $normalizedCustomerPhone): DirectOrder {
            $lockedProducts = DirectProduct::query()
                ->with('orderedTiers')
                ->whereIn('id', $sortedProductIds)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($normalizedCustomerPhone !== '') {
                $recentPendingUnpaid = DirectOrder::query()
                    ->where('status', DirectOrder::STATUS_PENDING)
                    ->where('payment_status', DirectOrder::PAYMENT_STATUS_UNPAID)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->get(['id', 'phone_whatsapp'])
                    ->filter(fn (DirectOrder $existing): bool => $this->normalizePhone((string) $existing->phone_whatsapp) === $normalizedCustomerPhone)
                    ->count();

                if ($recentPendingUnpaid >= self::MAX_UNPAID_PENDING_PER_24H) {
                    throw new OrderRateLimitException(
                        'You already have '.self::MAX_UNPAID_PENDING_PER_24H.' pending unpaid orders awaiting confirmation from this WhatsApp number. Please confirm or complete payment on existing orders before placing another.'
                    );
                }
            }

            $evaluatedLines = [];
            $hasWholesaleLine = false;
            $hasRetailLine = false;
            $subtotal = 0;

            foreach ($sortedProductIds as $productId) {
                $locked = $lockedProducts->get($productId);
                if (! $locked instanceof DirectProduct) {
                    throw new InvalidOrderQuantityException('Selected cable SKU could not be found.');
                }

                if (! $locked->is_active) {
                    throw new InvalidOrderQuantityException("Cable SKU {$locked->sku} is currently paused and unavailable for orders.");
                }

                $entry = $consolidated[$productId];
                $isSamplePack = $entry['is_sample_pack'];
                $effectiveQuantity = $isSamplePack
                    ? (int) $locked->sample_pack_qty
                    : $entry['quantity'];

                if (! $isSamplePack && $effectiveQuantity < 1) {
                    throw new InvalidOrderQuantityException(
                        'Order quantity must be between 1 and '.number_format(self::MAX_ORDER_QUANTITY).' pieces.'
                    );
                }

                $strategy = $this->pricingFactory->forProduct($locked);
                $quote = $strategy->quote($locked, $effectiveQuantity, $isSamplePack);

                if ($locked->stock_qty < $quote->quantity) {
                    throw new InsufficientStockException(
                        "Insufficient stock for {$locked->sku}: only {$locked->stock_qty} piece(s) left in factory inventory."
                    );
                }

                if (! $isSamplePack && $quote->quantity > self::MAX_ORDER_QUANTITY) {
                    throw new InvalidOrderQuantityException(
                        'Order quantity must be between 1 and '.number_format(self::MAX_ORDER_QUANTITY).' pieces.'
                    );
                }

                if ($quote->orderType === DirectOrder::TYPE_WHOLESALE) {
                    $hasWholesaleLine = true;
                } elseif ($quote->orderType === DirectOrder::TYPE_RETAIL) {
                    $hasRetailLine = true;
                }

                $subtotal += $quote->lineTotalPkr;
                $evaluatedLines[] = [
                    'product' => $locked,
                    'quote' => $quote,
                ];
            }

            $combinedOrderType = $hasWholesaleLine
                ? DirectOrder::TYPE_WHOLESALE
                : ($hasRetailLine ? DirectOrder::TYPE_RETAIL : DirectOrder::TYPE_SAMPLE_PACK);

            if ($combinedOrderType === DirectOrder::TYPE_WHOLESALE && $paymentMethod === DirectOrder::PAYMENT_COD) {
                throw new InvalidPaymentMethodException(
                    'Cash on Delivery is unavailable for Wholesale Bulk orders. Please choose Bank Transfer or 25% Advance + Balance.'
                );
            }

            $orderNumber = $this->generateUniqueOrderNumber();
            $shippingFee = 0;
            $total = $subtotal + $shippingFee;

            $order = DirectOrder::query()->create([
                'order_number' => $orderNumber,
                'order_type' => $combinedOrderType,
                'customer_name' => trim((string) $customer['customer_name']),
                'shop_name' => filled($customer['shop_name'] ?? null) ? trim((string) $customer['shop_name']) : null,
                'phone_whatsapp' => trim((string) $customer['phone_whatsapp']),
                'city' => trim((string) $customer['city']),
                'shipping_address' => trim((string) $customer['shipping_address']),
                'subtotal_pkr' => $subtotal,
                'shipping_fee_pkr' => $shippingFee,
                'total_pkr' => $total,
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'status' => DirectOrder::STATUS_PENDING,
                'customer_notes' => filled($customer['customer_notes'] ?? null) ? trim((string) $customer['customer_notes']) : null,
            ]);

            foreach ($evaluatedLines as $line) {
                /** @var DirectProduct $locked */
                $locked = $line['product'];
                $quote = $line['quote'];

                $locked->decrement('stock_qty', $quote->quantity);

                DirectOrderItem::query()->create([
                    'direct_order_id' => $order->id,
                    'direct_product_id' => $locked->id,
                    'product_title_snapshot' => $locked->title,
                    'sku_snapshot' => $locked->sku,
                    'quantity' => $quote->quantity,
                    'applied_tier_label' => $quote->appliedTierLabel,
                    'unit_price_pkr' => $quote->unitPricePkr,
                    'unit_cost_snapshot_pkr' => $locked->cost_price_pkr !== null ? (int) $locked->cost_price_pkr : null,
                    'line_total_pkr' => $quote->lineTotalPkr,
                ]);
            }

            return $order->load('items.product');
        });

        $updatedProducts = DirectProduct::query()
            ->whereIn('id', $sortedProductIds)
            ->orderBy('id', 'asc')
            ->get();

        $catalogSync = $this->catalogSync ?? app(DirectCatalogSyncService::class);
        foreach ($updatedProducts as $updatedProduct) {
            $catalogSync->syncProduct($updatedProduct);
        }

        $skuList = $order->items->pluck('sku_snapshot')->implode(', ');
        $totalUnits = (int) $order->items->sum('quantity');

        $webhooks = $this->webhookDispatcher ?? app(WebhookDispatcherService::class);
        $webhooks->dispatch('order.placed', [
            'order_number' => $order->order_number,
            'order_type' => $order->order_type,
            'customer_name' => $order->customer_name,
            'shop_name' => $order->shop_name,
            'city' => $order->city,
            'sku' => $skuList,
            'item_count' => $order->items->count(),
            'quantity' => $totalUnits,
            'total_pkr' => $order->total_pkr,
            'payment_method' => $order->payment_method,
            'summary' => "New {$order->order_type} order {$order->order_number} ({$skuList}, {$totalUnits} pcs) from {$order->customer_name} ({$order->city}) — Rs. ".number_format($order->total_pkr),
        ]);

        foreach ($updatedProducts as $updatedProduct) {
            if ($updatedProduct->stock_qty <= $updatedProduct->low_stock_threshold) {
                $webhooks->dispatch('stock.low_threshold', [
                    'sku' => $updatedProduct->sku,
                    'title' => $updatedProduct->title,
                    'stock_qty' => $updatedProduct->stock_qty,
                    'low_stock_threshold' => $updatedProduct->low_stock_threshold,
                    'summary' => "Low cable stock alert: {$updatedProduct->sku} has only {$updatedProduct->stock_qty} pcs left (threshold {$updatedProduct->low_stock_threshold}).",
                ]);
            }
        }

        return $order;
    }

    /**
     * Consolidate duplicate product IDs cleanly and enforce 1..10 distinct SKU bag boundaries.
     *
     * @param  list<array{direct_product_id: int|string, quantity: int|string, is_sample_pack?: bool|int|string|null}>  $requestedItems
     * @return array<int, array{quantity: int, is_sample_pack: bool}>
     */
    private function consolidateRequestedItems(array $requestedItems): array
    {
        if ($requestedItems === []) {
            throw new InvalidOrderQuantityException('Please add at least one cable SKU before placing an order.');
        }

        $consolidated = [];

        foreach ($requestedItems as $item) {
            $productId = (int) ($item['direct_product_id'] ?? 0);
            if ($productId <= 0) {
                throw new InvalidOrderQuantityException('Invalid cable SKU selected.');
            }

            $isSample = filter_var($item['is_sample_pack'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $qty = (int) ($item['quantity'] ?? 0);

            if (! $isSample && $qty < 1) {
                throw new InvalidOrderQuantityException(
                    'Order quantity must be between 1 and '.number_format(self::MAX_ORDER_QUANTITY).' pieces.'
                );
            }

            if (! isset($consolidated[$productId])) {
                $consolidated[$productId] = [
                    'quantity' => $qty,
                    'is_sample_pack' => $isSample,
                ];
            } else {
                // Merge quantities for repeated SKU entries cleanly
                if ($isSample || $consolidated[$productId]['is_sample_pack']) {
                    $consolidated[$productId]['is_sample_pack'] = true;
                } else {
                    $consolidated[$productId]['quantity'] += $qty;
                }
            }

            if (count($consolidated) > self::MAX_BAG_SKUS) {
                throw new InvalidOrderQuantityException(
                    'You can include up to '.self::MAX_BAG_SKUS.' distinct cable SKUs in a single wholesale bag order.'
                );
            }
        }

        return $consolidated;
    }

    /**
     * Look up an order passwordlessly matching both Order Number and normalized WhatsApp digits.
     */
    public function trackOrder(string $orderNumber, string $phone): ?DirectOrder
    {
        $cleanOrder = strtoupper(trim($orderNumber));
        $normalizedPhone = $this->normalizePhone($phone);

        if ($cleanOrder === '' || strlen($normalizedPhone) < 7) {
            return null;
        }

        $order = DirectOrder::query()
            ->with('items.product')
            ->where('order_number', $cleanOrder)
            ->first();

        if ($order === null) {
            return null;
        }

        if ($this->normalizePhone((string) $order->phone_whatsapp) !== $normalizedPhone) {
            return null;
        }

        return $order;
    }

    /**
     * Normalize Pakistani and international phone formats (e.g. +92 300 1234567 == 0300-1234567).
     */
    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '92') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) >= 10) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }

    private function generateUniqueOrderNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "PS-{$year}-";

        $latest = DirectOrder::query()
            ->where('order_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('order_number');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/^PS-\d{4}-(\d+)$/', $latest, $m) === 1) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        for ($i = 0; $i < 10; $i++) {
            $candidate = sprintf('%s%04d', $prefix, $nextSeq + $i);
            if (! DirectOrder::query()->where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.strtoupper(Str::random(6));
    }
}
