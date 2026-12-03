<?php

namespace App\Http\Controllers;

use App\Domain\Commerce\DirectOrderService;
use App\Domain\Commerce\Exceptions\InsufficientStockException;
use App\Domain\Commerce\Exceptions\InvalidPaymentMethodException;
use App\Domain\Commerce\Pricing\InvalidOrderQuantityException;
use App\Domain\Commerce\Pricing\PricingStrategyFactory;
use App\Models\DirectOrder;
use App\Models\DirectPriceTier;
use App\Models\DirectProduct;
use App\Services\SiteSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;

/**
 * Zero-login public B2B Wholesale & Direct Cable Storefront (/wholesale & /track-order).
 */
class DirectStorefrontController extends Controller
{
    public function index(Request $request, SiteSettingsService $settings): View
    {
        $connectorFilter = trim((string) $request->query('connector', ''));
        $wattageFilter = (int) $request->query('wattage', 0);
        $modeFilter = (string) $request->query('mode', 'all');
        if (! in_array($modeFilter, ['all', 'wholesale', 'retail'], true)) {
            $modeFilter = 'all';
        }

        $query = DirectProduct::query()
            ->active()
            ->with('orderedTiers')
            ->orderBy('power_wattage')
            ->orderBy('id');

        if ($connectorFilter !== '' && str_contains($connectorFilter, '->')) {
            [$from, $to] = array_pad(explode('->', $connectorFilter, 2), 2, '');
            if ($from !== '' && $to !== '') {
                $query->where('connector_from', trim($from))
                    ->where('connector_to', trim($to));
            }
        }

        if ($wattageFilter > 0) {
            $query->where('power_wattage', $wattageFilter);
        }

        if ($modeFilter === 'wholesale') {
            $query->whereIn('selling_mode', [DirectProduct::MODE_WHOLESALE_ONLY, DirectProduct::MODE_HYBRID]);
        } elseif ($modeFilter === 'retail') {
            $query->whereIn('selling_mode', [DirectProduct::MODE_HYBRID, DirectProduct::MODE_RETAIL_ONLY]);
        }

        $products = $query->get();

        $allActive = DirectProduct::query()->active()->get(['connector_from', 'connector_to', 'power_wattage']);
        $connectorOptions = $allActive
            ->map(fn (DirectProduct $p): array => [
                'key' => "{$p->connector_from}->{$p->connector_to}",
                'label' => "{$p->connector_from} → {$p->connector_to}",
            ])
            ->unique('key')
            ->values();
        $wattageOptions = $allActive->pluck('power_wattage')->unique()->sort()->values();

        return view('direct.index', [
            'products' => $products,
            'connectorOptions' => $connectorOptions,
            'wattageOptions' => $wattageOptions,
            'activeConnector' => $connectorFilter,
            'activeWattage' => $wattageFilter,
            'activeMode' => $modeFilter,
            'whatsappNumber' => $settings->commerceWhatsappNumber(),
        ]);
    }

    public function show(
        string $slug,
        PricingStrategyFactory $pricingFactory,
        SiteSettingsService $settings,
    ): View {
        $product = DirectProduct::query()
            ->active()
            ->with(['orderedTiers', 'linkedProduct:id,slug,normalized_title,brand,model_number'])
            ->where('slug', $slug)
            ->firstOrFail();

        $strategy = $pricingFactory->forProduct($product);
        $minQty = $strategy->minimumQuantity($product);

        $tiersData = $product->orderedTiers
            ->map(fn (DirectPriceTier $t): array => [
                'min_qty' => (int) $t->min_qty,
                'max_qty' => $t->max_qty !== null ? (int) $t->max_qty : null,
                'unit_price_pkr' => (int) $t->unit_price_pkr,
                'pack_label' => (string) ($t->pack_label ?: "Bulk {$t->min_qty}+ pcs"),
            ])
            ->values()
            ->all();

        // Explicit public whitelist ensures internal cost_price_pkr is NEVER exposed.
        $publicPricingConfig = [
            'sku' => $product->sku,
            'title' => $product->title,
            'connector_pair' => $product->connectorPairLabel(),
            'wattage' => (int) $product->power_wattage,
            'selling_mode' => $product->selling_mode,
            'min_order_qty' => (int) $product->min_order_qty,
            'minimum_allowed_qty' => $minQty,
            'retail_price_pkr' => $product->retail_price_pkr !== null ? (int) $product->retail_price_pkr : null,
            'allow_sample_pack' => (bool) $product->allow_sample_pack && (int) ($product->sample_pack_price_pkr ?? 0) > 0,
            'sample_pack_qty' => (int) $product->sample_pack_qty,
            'sample_pack_price_pkr' => $product->sample_pack_price_pkr !== null ? (int) $product->sample_pack_price_pkr : null,
            'tiers' => $tiersData,
            'whatsapp_number' => $settings->commerceWhatsappDigits(),
        ];

        $initialQuote = $product->stock_qty >= $minQty
            ? $strategy->quote($product, $minQty, false)
            : null;

        return view('direct.show', [
            'product' => $product,
            'strategy' => $strategy,
            'minQty' => $minQty,
            'initialQuote' => $initialQuote,
            'publicPricingConfig' => $publicPricingConfig,
            'paymentMethods' => DirectOrder::PAYMENT_METHODS,
            'whatsappDigits' => $settings->commerceWhatsappDigits(),
            'bankDetails' => $settings->commerceBankDetails(),
        ]);
    }

    public function placeOrder(
        Request $request,
        string $slug,
        DirectOrderService $orderService,
    ): RedirectResponse {
        $product = DirectProduct::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $isSamplePack = $request->boolean('is_sample_pack');

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'phone_whatsapp' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:80'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_keys(DirectOrder::PAYMENT_METHODS))],
            'quantity' => [$isSamplePack ? 'nullable' : 'required', 'integer', 'min:1', 'max:1000000'],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $quantity = $isSamplePack
            ? (int) $product->sample_pack_qty
            : (int) ($validated['quantity'] ?? $product->min_order_qty);

        try {
            $order = $orderService->placeOrder($validated, $product, $quantity, $isSamplePack);
        } catch (InvalidPaymentMethodException $e) {
            return back()
                ->withInput()
                ->withErrors(['payment_method' => $e->getMessage()]);
        } catch (InvalidOrderQuantityException|InsufficientStockException|InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()->to(URL::signedRoute('wholesale.confirmation', [
            'orderNumber' => $order->order_number,
        ]));
    }

    public function confirmation(
        Request $request,
        string $orderNumber,
        SiteSettingsService $settings,
    ): View {
        abort_unless($request->hasValidSignature(), 403);

        $order = DirectOrder::query()
            ->with('items.product')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('direct.confirmation', [
            'order' => $order,
            'bankDetails' => $settings->commerceBankDetails(),
            'whatsappDigits' => $settings->commerceWhatsappDigits(),
        ]);
    }

    public function trackForm(): View
    {
        return view('direct.track', [
            'searched' => false,
            'order' => null,
            'orderNumberInput' => '',
            'phoneInput' => '',
        ]);
    }

    public function trackLookup(Request $request, DirectOrderService $orderService): View
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:32'],
            'phone_whatsapp' => ['required', 'string', 'max:40'],
        ]);

        $order = $orderService->trackOrder(
            (string) $validated['order_number'],
            (string) $validated['phone_whatsapp']
        );

        return view('direct.track', [
            'searched' => true,
            'order' => $order,
            'orderNumberInput' => (string) $validated['order_number'],
            'phoneInput' => (string) $validated['phone_whatsapp'],
        ]);
    }
}
