<?php

namespace App\Http\Controllers;

use App\Domain\Commerce\DirectOrderService;
use App\Domain\Commerce\Exceptions\InsufficientStockException;
use App\Domain\Commerce\Exceptions\InvalidPaymentMethodException;
use App\Domain\Commerce\Exceptions\OrderRateLimitException;
use App\Domain\Commerce\Pricing\InvalidOrderQuantityException;
use App\Domain\Commerce\Pricing\PricingStrategyFactory;
use App\Models\DirectOrder;
use App\Models\DirectPriceTier;
use App\Models\DirectProduct;
use App\Services\SiteSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Zero-login public B2B Wholesale & Direct Cable Storefront (/wholesale, /wholesale/bag & /track-order).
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

    public function bag(
        Request $request,
        PricingStrategyFactory $pricingFactory,
        SiteSettingsService $settings,
    ): View {
        $whatsappDigits = $settings->commerceWhatsappDigits();

        $products = DirectProduct::query()
            ->active()
            ->with('orderedTiers')
            ->orderBy('power_wattage')
            ->orderBy('id')
            ->get();

        $catalogPayload = $products
            ->map(fn (DirectProduct $p): array => $this->buildPublicProductMeta($p, $pricingFactory, $whatsappDigits))
            ->values()
            ->all();

        return view('direct.bag', [
            'catalogPayload' => $catalogPayload,
            'paymentMethods' => DirectOrder::PAYMENT_METHODS,
            'whatsappDigits' => $whatsappDigits,
            'bankDetails' => $settings->commerceBankDetails(),
            'checkoutToken' => $this->issueCheckoutToken($request),
        ]);
    }

    public function bagQuote(
        Request $request,
        PricingStrategyFactory $pricingFactory,
        SiteSettingsService $settings,
    ): JsonResponse {
        $rawSlugs = trim((string) $request->query('slugs', ''));
        $requestedSlugs = $rawSlugs !== ''
            ? array_values(array_slice(array_filter(array_map('trim', explode(',', $rawSlugs))), 0, DirectOrderService::MAX_BAG_SKUS))
            : [];

        $query = DirectProduct::query()
            ->active()
            ->with('orderedTiers')
            ->orderBy('power_wattage')
            ->orderBy('id');

        if ($requestedSlugs !== []) {
            $query->whereIn('slug', $requestedSlugs);
        }

        $whatsappDigits = $settings->commerceWhatsappDigits();
        $items = $query->get()
            ->map(fn (DirectProduct $p): array => $this->buildPublicProductMeta($p, $pricingFactory, $whatsappDigits))
            ->values()
            ->all();

        return response()->json([
            'items' => $items,
            'whatsapp_number' => $whatsappDigits,
        ]);
    }

    public function show(
        Request $request,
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
        $whatsappDigits = $settings->commerceWhatsappDigits();

        $publicPricingConfig = $this->buildPublicProductMeta($product, $pricingFactory, $whatsappDigits);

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
            'whatsappDigits' => $whatsappDigits,
            'bankDetails' => $settings->commerceBankDetails(),
            'checkoutToken' => $this->issueCheckoutToken($request),
        ]);
    }

    public function placeOrder(
        Request $request,
        string $slug,
        DirectOrderService $orderService,
    ): RedirectResponse {
        if ($this->hasHoneypotInput($request)) {
            return redirect()
                ->route('wholesale.show', $slug)
                ->withErrors(['checkout' => 'Unable to process this request. Please review the form and try again.']);
        }

        $product = DirectProduct::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($tokenError = $this->verifyCheckoutToken($request)) {
            return $tokenError;
        }

        $isSamplePack = $request->boolean('is_sample_pack');

        if ($isSamplePack && (! $product->allow_sample_pack || (int) ($product->sample_pack_price_pkr ?? 0) <= 0 || (int) ($product->sample_pack_qty ?? 0) <= 0)) {
            return back()
                ->withInput()
                ->withErrors(['is_sample_pack' => 'Sample packs are unavailable for this cable SKU.']);
        }

        $validated = $request->validate(array_merge($this->customerValidationRules(), [
            'quantity' => $isSamplePack ? ['nullable'] : ['required', 'integer', 'min:1', 'max:'.DirectOrderService::MAX_ORDER_QUANTITY],
        ]));

        $customerPayload = $this->extractCustomerPayload($validated);
        $quantity = $isSamplePack
            ? (int) $product->sample_pack_qty
            : (int) $validated['quantity'];

        try {
            $order = $orderService->placeOrder($customerPayload, $product, $quantity, $isSamplePack);
        } catch (InvalidPaymentMethodException $e) {
            return back()->withInput()->withErrors(['payment_method' => $e->getMessage()]);
        } catch (OrderRateLimitException $e) {
            return back()->withInput()->withErrors(['phone_whatsapp' => $e->getMessage()]);
        } catch (InvalidOrderQuantityException|InsufficientStockException|InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        $this->consumeCheckoutToken($request);

        return redirect()->to(URL::signedRoute('wholesale.confirmation', [
            'orderNumber' => $order->order_number,
        ]));
    }

    public function placeBagOrder(
        Request $request,
        DirectOrderService $orderService,
    ): RedirectResponse {
        if ($this->hasHoneypotInput($request)) {
            return redirect()
                ->route('wholesale.bag')
                ->withErrors(['checkout' => 'Unable to process this request. Please review the form and try again.']);
        }

        if ($tokenError = $this->verifyCheckoutToken($request)) {
            return $tokenError;
        }

        $validated = $request->validate(array_merge($this->customerValidationRules(), [
            'items' => ['required', 'array', 'min:1', 'max:'.DirectOrderService::MAX_BAG_SKUS],
            'items.*.direct_product_id' => ['required', 'integer', 'exists:direct_products,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:'.DirectOrderService::MAX_ORDER_QUANTITY],
            'items.*.is_sample_pack' => ['nullable', 'boolean'],
        ]));

        $requestedItems = [];
        foreach ($validated['items'] as $index => $row) {
            $isSample = filter_var($row['is_sample_pack'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (! $isSample && (int) ($row['quantity'] ?? 0) < 1) {
                return back()
                    ->withInput()
                    ->withErrors(["items.{$index}.quantity" => 'Each non-sample SKU must have a quantity of at least 1.']);
            }

            $requestedItems[] = [
                'direct_product_id' => (int) $row['direct_product_id'],
                'quantity' => $isSample ? 1 : (int) $row['quantity'],
                'is_sample_pack' => $isSample,
            ];
        }

        $customerPayload = $this->extractCustomerPayload($validated);

        try {
            $order = $orderService->placeMultiItemOrder($customerPayload, $requestedItems);
        } catch (InvalidPaymentMethodException $e) {
            return back()->withInput()->withErrors(['payment_method' => $e->getMessage()]);
        } catch (OrderRateLimitException $e) {
            return back()->withInput()->withErrors(['phone_whatsapp' => $e->getMessage()]);
        } catch (InvalidOrderQuantityException|InsufficientStockException|InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        $this->consumeCheckoutToken($request);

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

    /**
     * Explicit public whitelist — guarantees cost_price_pkr is NEVER leaked to browsers.
     *
     * @return array<string, mixed>
     */
    private function buildPublicProductMeta(
        DirectProduct $product,
        PricingStrategyFactory $pricingFactory,
        string $whatsappDigits,
    ): array {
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

        return [
            'id' => (int) $product->id,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'title' => $product->title,
            'connector_pair' => $product->connectorPairLabel(),
            'wattage' => (int) $product->power_wattage,
            'image_url' => $product->resolvedImageUrl(),
            'selling_mode' => $product->selling_mode,
            'mode_label' => $product->modeLabel(),
            'min_order_qty' => (int) $product->min_order_qty,
            'minimum_allowed_qty' => $minQty,
            'stock_qty' => (int) $product->stock_qty,
            'retail_price_pkr' => $product->retail_price_pkr !== null ? (int) $product->retail_price_pkr : null,
            'allow_sample_pack' => (bool) $product->allow_sample_pack && (int) ($product->sample_pack_price_pkr ?? 0) > 0,
            'sample_pack_qty' => (int) $product->sample_pack_qty,
            'sample_pack_price_pkr' => $product->sample_pack_price_pkr !== null ? (int) $product->sample_pack_price_pkr : null,
            'tiers' => $tiersData,
            'whatsapp_number' => $whatsappDigits,
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function customerValidationRules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:160'],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'phone_whatsapp' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:80'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_keys(DirectOrder::PAYMENT_METHODS))],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractCustomerPayload(array $validated): array
    {
        return [
            'customer_name' => $validated['customer_name'],
            'shop_name' => $validated['shop_name'] ?? null,
            'phone_whatsapp' => $validated['phone_whatsapp'],
            'city' => $validated['city'],
            'shipping_address' => $validated['shipping_address'],
            'payment_method' => $validated['payment_method'],
            'customer_notes' => $validated['customer_notes'] ?? null,
        ];
    }

    private function hasHoneypotInput(Request $request): bool
    {
        return filled($request->input('website_url')) || filled($request->input('hp_field'));
    }

    private function issueCheckoutToken(Request $request): string
    {
        $token = Str::random(40);
        $activeTokens = array_values(array_slice(
            array_filter((array) $request->session()->get('direct_checkout_tokens', []), 'is_string'),
            -4
        ));
        $activeTokens[] = $token;
        $request->session()->put('direct_checkout_tokens', $activeTokens);

        return $token;
    }

    private function verifyCheckoutToken(Request $request): ?RedirectResponse
    {
        $submittedToken = trim((string) $request->input('checkout_token', ''));
        $hasIssuedSessionTokens = $request->session()->has('direct_checkout_tokens');
        $activeSessionTokens = array_filter((array) $request->session()->get('direct_checkout_tokens', []), 'is_string');
        $consumedSessionTokens = array_filter((array) $request->session()->get('direct_checkout_consumed', []), 'is_string');

        if ($submittedToken !== '') {
            if (
                in_array($submittedToken, $consumedSessionTokens, true)
                || Cache::has('direct_checkout_consumed:'.sha1($submittedToken))
                || ($hasIssuedSessionTokens && ! in_array($submittedToken, $activeSessionTokens, true))
            ) {
                return back()
                    ->withInput()
                    ->withErrors(['checkout_token' => 'This order form was already submitted. Check Track Order or refresh the page to place another order.']);
            }
        } elseif ($hasIssuedSessionTokens) {
            return back()
                ->withInput()
                ->withErrors(['checkout_token' => 'Missing checkout session token. Please refresh the page and submit again.']);
        }

        return null;
    }

    private function consumeCheckoutToken(Request $request): void
    {
        $submittedToken = trim((string) $request->input('checkout_token', ''));
        if ($submittedToken === '') {
            return;
        }

        $activeSessionTokens = array_filter((array) $request->session()->get('direct_checkout_tokens', []), 'is_string');
        $consumedSessionTokens = array_filter((array) $request->session()->get('direct_checkout_consumed', []), 'is_string');

        $remainingTokens = array_values(array_filter(
            $activeSessionTokens,
            fn (string $token): bool => ! hash_equals($token, $submittedToken)
        ));
        $request->session()->put('direct_checkout_tokens', $remainingTokens);
        $request->session()->put(
            'direct_checkout_consumed',
            array_values(array_slice(array_merge($consumedSessionTokens, [$submittedToken]), -20))
        );
        Cache::put('direct_checkout_consumed:'.sha1($submittedToken), true, now()->addMinutes(30));
    }
}
