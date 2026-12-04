@extends('layouts.app')

@section('title', $product->title.' | PriceScout Direct')
@section('meta_description', "Order {$product->title} ({$product->connectorPairLabel()}, {$product->power_wattage}W) factory-direct across Pakistan in wholesale bulk cartons or single units.")
@section('canonical_url', route('wholesale.show', $product->slug))

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8 flex-1">
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('wholesale.index') }}" class="hover:text-indigo-600 transition">Wholesale Cables</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900 truncate">{{ $product->sku }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Specs & Bulk Tier Table --}}
        <div class="lg:col-span-7 space-y-6">
            <section class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5">
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 overflow-hidden p-3 flex items-center justify-center">
                    <img
                        src="{{ $product->resolvedImageUrl() }}"
                        alt="{{ $product->title }}"
                        class="w-full max-h-60 object-contain"
                    >
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-bold">
                        {{ $product->connectorPairLabel() }} · {{ $product->power_wattage }}W
                    </span>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200">
                        {{ $product->modeLabel() }}
                    </span>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $product->stock_qty > 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        {{ $product->stock_qty > 0 ? number_format($product->stock_qty).' pcs ready for dispatch' : 'Currently Out of Stock' }}
                    </span>
                </div>

                <div>
                    <div class="text-xs font-mono text-slate-400">SKU {{ $product->sku }}</div>
                    <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">{{ $product->title }}</h1>
                    @if ($product->description)
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $product->description }}</p>
                    @endif
                </div>

                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs pt-2 border-t border-slate-100">
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-slate-500">Connectors</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $product->connectorPairLabel() }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-slate-500">Power Rating</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $product->power_wattage }}W Max</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-slate-500">Cable Length</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $product->length_cm }} cm</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-slate-500">Warranty</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $product->warranty_months }} Months</dd>
                    </div>
                </dl>

                @if ($product->supported_protocols || $product->material)
                    <div class="text-xs text-slate-600 space-y-1">
                        <div><strong>Jacket Material:</strong> {{ $product->material }}</div>
                        @if ($product->supported_protocols)
                            <div><strong>Protocols:</strong> {{ $product->supported_protocols }}</div>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Bulk & Retail Pricing Tiers Table --}}
            <section class="bg-white rounded-3xl border border-slate-200 p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Factory Tier Pricing Matrix</h2>
                    <span class="text-xs text-slate-500">Minimum Bulk MOQ: {{ number_format($product->min_order_qty) }} pcs</span>
                </div>

                @if ($product->orderedTiers->isNotEmpty() && $product->selling_mode !== \App\Models\DirectProduct::MODE_RETAIL_ONLY)
                    {{-- Mobile Stacked Tier Cards --}}
                    <div class="sm:hidden space-y-2.5">
                        @foreach ($product->orderedTiers as $tier)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-900">{{ $tier->pack_label ?: 'Bulk Pack' }}</div>
                                    <div class="text-xs text-slate-600 tabular-nums whitespace-nowrap">
                                        {{ number_format($tier->min_qty) }}@if ($tier->max_qty) – {{ number_format($tier->max_qty) }} pcs @else + pcs @endif
                                    </div>
                                </div>
                                <div class="text-sm font-extrabold text-emerald-700 tabular-nums whitespace-nowrap shrink-0">
                                    Rs. {{ number_format($tier->unit_price_pkr) }} / pc
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Tablet & Desktop Table --}}
                    <div class="hidden sm:block overflow-x-auto border border-slate-200 rounded-2xl">
                        <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Pack Tier</th>
                                    <th class="px-4 py-3">Quantity Bracket</th>
                                    <th class="px-4 py-3 text-right">Unit Price (PKR)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($product->orderedTiers as $tier)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $tier->pack_label ?: 'Bulk Pack' }}</td>
                                        <td class="px-4 py-3 text-slate-600 tabular-nums whitespace-nowrap">
                                            {{ number_format($tier->min_qty) }}
                                            @if ($tier->max_qty)
                                                – {{ number_format($tier->max_qty) }} pcs
                                            @else
                                                + pcs
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums whitespace-nowrap">
                                            Rs. {{ number_format($tier->unit_price_pkr) }} / pc
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (in_array($product->selling_mode, [\App\Models\DirectProduct::MODE_HYBRID, \App\Models\DirectProduct::MODE_RETAIL_ONLY], true) && $product->retail_price_pkr)
                    <div class="rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-xs text-sky-900 flex items-center justify-between gap-2">
                        <span class="font-semibold">Single-Unit Retail Enabled (1 – {{ max(1, $product->min_order_qty - 1) }} pcs)</span>
                        <span class="font-bold tabular-nums">Rs. {{ number_format($product->retail_price_pkr) }} / pc</span>
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Interactive Calculator + Zero-Login Order Checkout --}}
        <section class="lg:col-span-5 bg-white rounded-3xl border border-slate-200 p-6 shadow-xs space-y-5">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Instant Price Calculator &amp; Order Form</h2>
                <p class="text-xs text-slate-500 mt-0.5">No account or signup needed. Confirm online or via WhatsApp.</p>
            </div>

            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Quick Quantity Presets --}}
            <div class="space-y-2">
                <div class="text-xs font-semibold text-slate-700">Quick Select Quantity:</div>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @if (in_array($product->selling_mode, [\App\Models\DirectProduct::MODE_HYBRID, \App\Models\DirectProduct::MODE_RETAIL_ONLY], true))
                        <button type="button" data-direct-preset="1" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold transition cursor-pointer">
                            1 pc (Retail)
                        </button>
                    @endif
                    @if ($product->selling_mode !== \App\Models\DirectProduct::MODE_RETAIL_ONLY)
                        <button type="button" data-direct-preset="100" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold transition cursor-pointer">
                            100 pcs
                        </button>
                        <button type="button" data-direct-preset="200" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold transition cursor-pointer">
                            200 pcs
                        </button>
                        <button type="button" data-direct-preset="500" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold transition cursor-pointer">
                            500 pcs
                        </button>
                    @endif
                    @if ($product->allow_sample_pack && $product->sample_pack_price_pkr)
                        <button type="button" data-direct-preset="sample" class="px-3 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 font-semibold transition cursor-pointer">
                            Sample Pack ({{ $product->sample_pack_qty }} pcs)
                        </button>
                    @endif
                </div>
            </div>

            {{-- Live Quote Box --}}
            <div class="rounded-2xl bg-slate-900 text-white p-4 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Applied Tier</span>
                    <span data-direct-tier-label class="font-semibold text-indigo-300">
                        {{ $initialQuote?->appliedTierLabel ?? 'Select quantity' }}
                    </span>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="text-xs text-slate-400">Unit Price</span>
                    <span data-direct-unit-price class="text-base font-bold tabular-nums">
                        {{ $initialQuote ? 'Rs. '.number_format($initialQuote->unitPricePkr) : '—' }}
                    </span>
                </div>
                <div class="pt-2 border-t border-slate-800 flex items-baseline justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">Estimated Total</span>
                    <span data-direct-total-price class="text-2xl font-extrabold text-emerald-400 tabular-nums">
                        {{ $initialQuote ? 'Rs. '.number_format($initialQuote->lineTotalPkr) : '—' }}
                    </span>
                </div>
                <div data-direct-mode-note class="text-xs text-emerald-300 pt-1"></div>
            </div>

            <form
                method="POST"
                action="{{ route('wholesale.order', $product->slug) }}"
                data-direct-order-form
                data-direct-pricing='@json($publicPricingConfig)'
                class="space-y-3.5 text-xs"
            >
                @csrf
                <input type="hidden" name="is_sample_pack" value="{{ old('is_sample_pack', '0') }}" data-direct-sample-input>
                <input type="hidden" name="checkout_token" value="{{ $checkoutToken ?? '' }}">
                <div class="hidden" aria-hidden="true">
                    <label for="hp-website-url">Website URL</label>
                    <input id="hp-website-url" type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
                    <label for="hp-field-trap">Leave Blank</label>
                    <input id="hp-field-trap" type="text" name="hp_field" value="" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="order-qty" class="block font-semibold text-slate-700 mb-1">Order Quantity (pcs)</label>
                        <input
                            id="order-qty"
                            type="number"
                            name="quantity"
                            min="1"
                            value="{{ old('quantity', $minQty) }}"
                            required
                            data-direct-qty-input
                            class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-bold text-slate-900 tabular-nums"
                        >
                    </div>

                    <div>
                        <label for="payment-method" class="block font-semibold text-slate-700 mb-1">Payment Method</label>
                        @php $defaultPay = $product->selling_mode === \App\Models\DirectProduct::MODE_WHOLESALE_ONLY ? 'bank_transfer' : 'cod'; @endphp
                        <select id="payment-method" name="payment_method" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-900">
                            @foreach ($paymentMethods as $pKey => $pLabel)
                                <option value="{{ $pKey }}" @selected(old('payment_method', $defaultPay) === $pKey)>{{ $pLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p data-direct-cod-hint class="text-[11px] text-slate-500"></p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="customer-name" class="block font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input id="customer-name" type="text" name="customer_name" value="{{ old('customer_name') }}" required placeholder="Muhammad Bilal" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                    <div>
                        <label for="shop-name" class="block font-semibold text-slate-700 mb-1">Shop / Business Name</label>
                        <input id="shop-name" type="text" name="shop_name" value="{{ old('shop_name') }}" placeholder="Hafeez Center Traders (optional)" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="phone-whatsapp" class="block font-semibold text-slate-700 mb-1">WhatsApp Mobile *</label>
                        <input id="phone-whatsapp" type="text" name="phone_whatsapp" value="{{ old('phone_whatsapp') }}" required placeholder="0300-1234567" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                    <div>
                        <label for="city" class="block font-semibold text-slate-700 mb-1">City *</label>
                        <input id="city" type="text" name="city" value="{{ old('city') }}" required placeholder="Lahore / Karachi / Islamabad" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                </div>

                <div>
                    <label for="shipping-address" class="block font-semibold text-slate-700 mb-1">Delivery Address / Market Counter *</label>
                    <textarea id="shipping-address" name="shipping_address" rows="2" required placeholder="Shop #24, Hall Road / Gulberg III" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">{{ old('shipping_address') }}</textarea>
                </div>

                <div>
                    <label for="customer-notes" class="block font-semibold text-slate-700 mb-1">Order Notes (optional)</label>
                    <input id="customer-notes" type="text" name="customer_notes" value="{{ old('customer_notes') }}" placeholder="Custom branding / courier preference..." class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                </div>

                <div class="pt-1 flex flex-col gap-2">
                    <button type="submit" data-direct-submit-btn class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        Confirm Direct Order →
                    </button>

                    <button
                        type="button"
                        data-add-wholesale-bag-from-form
                        data-bag-slug="{{ $product->slug }}"
                        class="w-full min-h-[40px] px-4 py-2 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs sm:text-sm font-bold transition cursor-pointer"
                    >
                        + Add to Wholesale Bag (Combine SKUs)
                    </button>

                    <a
                        href="https://wa.me/{{ $whatsappDigits }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-direct-whatsapp-link
                        class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold text-center inline-flex items-center justify-center transition"
                    >
                        Order / Negotiate on WhatsApp ↗
                    </a>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
