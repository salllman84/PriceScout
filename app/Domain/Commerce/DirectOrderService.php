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

    public function __construct(
        private readonly PricingStrategyFactory $pricingFactory,
        private ?WebhookDispatcherService $webhookDispatcher = null,
        private ?DirectCatalogSyncService $catalogSync = null,
    ) {}

    /**
     * Place a direct wholesale, retail, or sample-pack order inside a locked DB transaction.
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
        $paymentMethod = strtolower(trim((string) ($customer['payment_method'] ?? '')));

        if (! array_key_exists($paymentMethod, DirectOrder::PAYMENT_METHODS)) {
            throw new InvalidPaymentMethodException('Selected payment method is not supported.');
        }

        if (! $isSamplePack && $quantity < 1) {
            throw new InvalidOrderQuantityException(
                'Order quantity must be between 1 and '.number_format(self::MAX_ORDER_QUANTITY).' pieces.'
            );
        }

        $normalizedCustomerPhone = $this->normalizePhone((string) ($customer['phone_whatsapp'] ?? ''));

        $order = DB::transaction(function () use ($customer, $product, $quantity, $isSamplePack, $paymentMethod, $normalizedCustomerPhone): DirectOrder {
            /** @var DirectProduct $locked */
            $locked = DirectProduct::query()
                ->with('orderedTiers')
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_active) {
                throw new InvalidOrderQuantityException('This cable SKU is currently paused and unavailable for orders.');
            }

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

            $effectiveQuantity = $isSamplePack
                ? (int) $locked->sample_pack_qty
                : $quantity;

            $strategy = $this->pricingFactory->forProduct($locked);
            $quote = $strategy->quote($locked, $effectiveQuantity, $isSamplePack);

            if ($quote->orderType === DirectOrder::TYPE_WHOLESALE && $paymentMethod === DirectOrder::PAYMENT_COD) {
                throw new InvalidPaymentMethodException(
                    'Cash on Delivery is unavailable for Wholesale Bulk orders. Please choose Bank Transfer or 25% Advance + Balance.'
                );
            }

            if ($locked->stock_qty < $quote->quantity) {
                throw new InsufficientStockException(
                    "Insufficient stock: only {$locked->stock_qty} piece(s) left in factory inventory."
                );
            }

            if (! $isSamplePack && $quote->quantity > self::MAX_ORDER_QUANTITY) {
                throw new InvalidOrderQuantityException(
                    'Order quantity must be between 1 and '.number_format(self::MAX_ORDER_QUANTITY).' pieces.'
                );
            }

            $locked->decrement('stock_qty', $quote->quantity);

            $orderNumber = $this->generateUniqueOrderNumber();
            $shippingFee = 0;
            $subtotal = $quote->lineTotalPkr;
            $total = $subtotal + $shippingFee;

            $order = DirectOrder::query()->create([
                'order_number' => $orderNumber,
                'order_type' => $quote->orderType,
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

            DirectOrderItem::query()->create([
                'direct_order_id' => $order->id,
                'direct_product_id' => $locked->id,
                'product_title_snapshot' => $locked->title,
                'sku_snapshot' => $locked->sku,
                'quantity' => $quote->quantity,
                'applied_tier_label' => $quote->appliedTierLabel,
                'unit_price_pkr' => $quote->unitPricePkr,
                'line_total_pkr' => $quote->lineTotalPkr,
            ]);

            return $order->load('items.product');
        });

        $updatedProduct = DirectProduct::query()->find($product->id);
        if ($updatedProduct !== null) {
            ($this->catalogSync ?? app(DirectCatalogSyncService::class))->syncProduct($updatedProduct);
        }

        $firstItem = $order->items->first();
        $webhooks = $this->webhookDispatcher ?? app(WebhookDispatcherService::class);
        $webhooks->dispatch('order.placed', [
            'order_number' => $order->order_number,
            'order_type' => $order->order_type,
            'customer_name' => $order->customer_name,
            'shop_name' => $order->shop_name,
            'city' => $order->city,
            'sku' => $firstItem?->sku_snapshot,
            'quantity' => $firstItem?->quantity,
            'total_pkr' => $order->total_pkr,
            'payment_method' => $order->payment_method,
            'summary' => "New {$order->order_type} order {$order->order_number} from {$order->customer_name} ({$order->city}) — Rs. ".number_format($order->total_pkr),
        ]);

        if ($updatedProduct !== null && $updatedProduct->stock_qty <= $updatedProduct->low_stock_threshold) {
            $webhooks->dispatch('stock.low_threshold', [
                'sku' => $updatedProduct->sku,
                'title' => $updatedProduct->title,
                'stock_qty' => $updatedProduct->stock_qty,
                'low_stock_threshold' => $updatedProduct->low_stock_threshold,
                'summary' => "Low cable stock alert: {$updatedProduct->sku} has only {$updatedProduct->stock_qty} pcs left (threshold {$updatedProduct->low_stock_threshold}).",
            ]);
        }

        return $order;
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
