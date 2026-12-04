@extends('layouts.app')

@section('title', 'Multi-SKU Wholesale Bag & Combined Invoice | PriceScout Direct')
@section('meta_description', 'Combine multiple PriceScout Direct charging cable SKUs into one unified wholesale bulk carton or mixed retail shipment and receive one combined invoice without login.')
@section('canonical_url', route('wholesale.bag'))

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-6 flex-1">
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('wholesale.index') }}" class="hover:text-indigo-600 transition">Wholesale Cables</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900">Wholesale Bag</span>
    </nav>

    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Multi-SKU Wholesale Bag
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-600">
                Mix up to 10 cable SKUs (100+ pc wholesale cartons, single retail units, or shopkeeper sample packs) into one shipment and one combined commercial invoice. No login required.
            </p>
        </div>
        <a href="{{ route('wholesale.index') }}" class="text-xs sm:text-sm font-semibold text-indigo-600 hover:underline shrink-0">
            ← Add More Cables from Catalog
        </a>
    </header>

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
        data-bag-builder
        data-bag-catalog='@json($catalogPayload)'
        data-bag-quote-url="{{ route('wholesale.bag.quote') }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
    >
        {{-- Left Column: Bag Line Items + Quick Add SKU --}}
        <div class="lg:col-span-7 space-y-4">
            <section class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">
                        Selected Cable SKUs (<span data-bag-line-count>0</span>/10)
                    </h2>
                    <button
                        type="button"
                        data-bag-clear
                        class="text-xs font-semibold text-slate-500 hover:text-rose-600 cursor-pointer"
                    >
                        Clear Bag
                    </button>
                </div>

                <div data-bag-empty class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-8 text-center space-y-2">
                    <p class="text-sm font-semibold text-slate-700">Your wholesale bag is currently empty.</p>
                    <p class="text-xs text-slate-500">Select a cable below or browse the Wholesale catalog to add cartons to your shipment.</p>
                </div>

                <div data-bag-items-container class="divide-y divide-slate-100"></div>

                {{-- Quick Add Another Cable SKU Directly --}}
                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 text-xs">
                    <div class="flex-1">
                        <label for="bag-quick-add-select" class="block font-semibold text-slate-700 mb-1">Add Cable SKU to Bag</label>
                        <select id="bag-quick-add-select" data-bag-add-select class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 font-medium">
                            <option value="">Choose a cable SKU...</option>
                            @foreach ($catalogPayload as $skuMeta)
                                <option value="{{ $skuMeta['slug'] }}">
                                    {{ $skuMeta['sku'] }} — {{ $skuMeta['title'] }} ({{ $skuMeta['mode_label'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button
                        type="button"
                        data-bag-add-btn
                        class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold shrink-0 cursor-pointer transition"
                    >
                        + Add to Bag
                    </button>
                </div>
            </section>
        </div>

        {{-- Right Column: Combined Total & Unified Zero-Login Checkout --}}
        <section class="lg:col-span-5 bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-5">
            <div class="rounded-2xl bg-slate-900 text-white p-4 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Combined Channel Type</span>
                    <span data-bag-order-type class="font-semibold text-indigo-300 uppercase">—</span>
                </div>
                <div class="flex items-baseline justify-between text-xs">
                    <span class="text-slate-400">Total Pieces Across SKUs</span>
                    <span data-bag-total-qty class="font-bold text-slate-100 tabular-nums">0 pcs</span>
                </div>
                <div class="pt-2 border-t border-slate-800 flex items-baseline justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">Combined Subtotal</span>
                    <span data-bag-total-pkr class="text-2xl font-extrabold text-emerald-400 tabular-nums">Rs. 0</span>
                </div>
                <div data-bag-mode-note class="text-xs text-emerald-300"></div>
            </div>

            <form
                method="POST"
                action="{{ route('wholesale.bag.order') }}"
                data-bag-checkout-form
                class="space-y-3.5 text-xs"
            >
                @csrf
                <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
                <div class="hidden" aria-hidden="true">
                    <label for="bag-hp-website">Website URL</label>
                    <input id="bag-hp-website" type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
                    <label for="bag-hp-field">Leave Blank</label>
                    <input id="bag-hp-field" type="text" name="hp_field" value="" tabindex="-1" autocomplete="off">
                </div>
                <div data-bag-hidden-inputs></div>

                <div>
                    <label for="bag-payment-method" class="block font-semibold text-slate-700 mb-1">Payment Method *</label>
                    <select id="bag-payment-method" name="payment_method" data-bag-payment-select class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-900">
                        @foreach ($paymentMethods as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected(old('payment_method', 'bank_transfer') === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                    <p data-bag-cod-hint class="mt-1 text-[11px] text-slate-500"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="bag-customer-name" class="block font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input id="bag-customer-name" type="text" name="customer_name" value="{{ old('customer_name') }}" required placeholder="Muhammad Bilal" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                    <div>
                        <label for="bag-shop-name" class="block font-semibold text-slate-700 mb-1">Shop / Business Name</label>
                        <input id="bag-shop-name" type="text" name="shop_name" value="{{ old('shop_name') }}" placeholder="Hafeez Center Traders" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="bag-phone" class="block font-semibold text-slate-700 mb-1">WhatsApp Mobile *</label>
                        <input id="bag-phone" type="text" name="phone_whatsapp" value="{{ old('phone_whatsapp') }}" required placeholder="0300-1234567" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                    <div>
                        <label for="bag-city" class="block font-semibold text-slate-700 mb-1">City *</label>
                        <input id="bag-city" type="text" name="city" value="{{ old('city') }}" required placeholder="Lahore / Karachi / Islamabad" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    </div>
                </div>

                <div>
                    <label for="bag-address" class="block font-semibold text-slate-700 mb-1">Delivery Address / Market Counter *</label>
                    <textarea id="bag-address" name="shipping_address" rows="2" required placeholder="Shop #24, Hall Road / Gulberg III" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">{{ old('shipping_address') }}</textarea>
                </div>

                <div>
                    <label for="bag-notes" class="block font-semibold text-slate-700 mb-1">Order Notes (optional)</label>
                    <input id="bag-notes" type="text" name="customer_notes" value="{{ old('customer_notes') }}" placeholder="Mixed carton packing preference..." class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                </div>

                <div class="pt-1 flex flex-col gap-2">
                    <button
                        type="submit"
                        data-bag-submit-btn
                        class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-xs transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Place Combined Wholesale Order →
                    </button>

                    <a
                        href="https://wa.me/{{ $whatsappDigits }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-bag-whatsapp-link
                        class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold text-center inline-flex items-center justify-center transition"
                    >
                        Order / Negotiate Bag on WhatsApp ↗
                    </a>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
