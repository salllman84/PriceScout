@extends('layouts.app')

@section('title', 'Factory-Direct Wholesale & Retail Charging Cables | PriceScout')
@section('meta_description', 'Order PriceScout factory-direct fast charging mobile & laptop cables in bulk cartons (100/200/500+ pcs) or single units across Pakistan with WhatsApp handoff and bank/COD support.')
@section('canonical_url', route('wholesale.index'))

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8 flex-1">
    {{-- Hero Header --}}
    <section class="rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-6 sm:p-10 shadow-sm relative overflow-hidden">
        <div class="max-w-3xl space-y-3 relative z-10">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-xs font-semibold text-indigo-200">
                Factory-Direct B2B Wholesale &amp; Retail Supply
            </div>
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                PriceScout Direct Fast Charging &amp; Data Cables
            </h1>
            <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                Manufactured Type-A, Type-B, Type-C, and Apple Lightning cables (18W–100W) priced for mobile shopkeepers across Pakistan (100 / 200 / 500+ pcs tiers) and direct single-piece buyers on hybrid SKUs. Zero login required.
            </p>
            <div class="pt-2 flex flex-wrap items-center gap-3">
                <a href="{{ route('wholesale.bag') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold shadow-xs transition">
                    Wholesale Bag (<span data-wholesale-bag-count>0</span>) →
                </a>
                <a href="{{ route('order.track') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-white text-slate-900 hover:bg-slate-100 text-xs sm:text-sm font-bold shadow-xs transition">
                    Track Existing Order →
                </a>
                <a href="#catalog" class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-600 text-slate-100 hover:bg-slate-800 text-xs sm:text-sm font-semibold transition">
                    Browse Cable Catalog
                </a>
            </div>
        </div>
    </section>

    {{-- Interactive Filters --}}
    <section id="catalog" class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
        <form method="GET" action="{{ route('wholesale.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-xs sm:text-sm">
            <div>
                <label for="filter-connector" class="block text-xs font-semibold text-slate-600 mb-1">Connector Pair</label>
                <select id="filter-connector" name="connector" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    <option value="">All Connectors</option>
                    @foreach ($connectorOptions as $opt)
                        <option value="{{ $opt['key'] }}" @selected($activeConnector === $opt['key'])>{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-wattage" class="block text-xs font-semibold text-slate-600 mb-1">Power Rating</label>
                <select id="filter-wattage" name="wattage" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    <option value="">All Wattages</option>
                    @foreach ($wattageOptions as $w)
                        <option value="{{ $w }}" @selected((int) $activeWattage === (int) $w)>{{ $w }}W Fast Charge</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-mode" class="block text-xs font-semibold text-slate-600 mb-1">Order Mode</label>
                <select id="filter-mode" name="mode" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900">
                    <option value="all" @selected($activeMode === 'all')>All Availability Modes</option>
                    <option value="wholesale" @selected($activeMode === 'wholesale')>Wholesale Bulk (100+ pcs)</option>
                    <option value="retail" @selected($activeMode === 'retail')>Single Piece Available</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 min-h-[40px] px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">
                    Apply Filters
                </button>
                @if ($activeConnector !== '' || $activeWattage > 0 || $activeMode !== 'all')
                    <a href="{{ route('wholesale.index') }}" class="min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold inline-flex items-center">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Cable SKU Cards --}}
    @if ($products->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-2">
            <h2 class="text-base font-bold text-slate-900">No direct cable SKUs match those filters</h2>
            <p class="text-sm text-slate-500">Reset filters to see our complete Type-A, Type-B, Type-C, and Lightning lineup.</p>
            <div class="pt-2">
                <a href="{{ route('wholesale.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Show All Cables</a>
            </div>
        </div>
    @else
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($products as $cable)
                @php
                    $lowestBulk = $cable->lowestBulkPricePkr();
                    $baseBulk = $cable->highestBulkPricePkr();
                    $canRetail = in_array($cable->selling_mode, [\App\Models\DirectProduct::MODE_HYBRID, \App\Models\DirectProduct::MODE_RETAIL_ONLY], true) && $cable->retail_price_pkr > 0;
                @endphp
                <article class="bg-white rounded-3xl border border-slate-200 hover:border-indigo-300 shadow-xs overflow-hidden flex flex-col justify-between transition">
                    <a href="{{ route('wholesale.show', $cable->slug) }}" class="block bg-slate-50 border-b border-slate-100 overflow-hidden group">
                        <img
                            src="{{ $cable->resolvedImageUrl() }}"
                            alt="{{ $cable->title }}"
                            loading="lazy"
                            class="w-full h-44 object-contain p-3 group-hover:scale-[1.02] transition-transform duration-200"
                        >
                    </a>
                    <div class="p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-bold">
                                {{ $cable->connectorPairLabel() }} · {{ $cable->power_wattage }}W
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $cable->selling_mode === 'hybrid' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : ($cable->selling_mode === 'retail_only' ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-indigo-100 text-indigo-800 border border-indigo-200') }}">
                                {{ $cable->modeLabel() }}
                            </span>
                        </div>

                        <div>
                            <div class="text-[11px] font-mono text-slate-400">SKU {{ $cable->sku }} · {{ $cable->length_cm }}cm · {{ $cable->warranty_months }}m Warranty</div>
                            <h2 class="mt-1 text-lg font-bold text-slate-900 leading-snug">
                                <a href="{{ route('wholesale.show', $cable->slug) }}" class="hover:text-indigo-700 transition">
                                    {{ $cable->title }}
                                </a>
                            </h2>
                            @if ($cable->supported_protocols)
                                <p class="mt-1 text-xs text-slate-500">{{ $cable->supported_protocols }}</p>
                            @endif
                        </div>

                        {{-- Tiered Pricing Snapshot --}}
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-3.5 space-y-2 text-xs">
                            @if ($cable->selling_mode !== \App\Models\DirectProduct::MODE_RETAIL_ONLY && $lowestBulk !== null)
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold text-slate-600">Bulk From (500+ pcs)</span>
                                    <span class="text-lg font-extrabold text-emerald-700 tabular-nums">Rs. {{ number_format($lowestBulk) }} / pc</span>
                                </div>
                                @if ($baseBulk !== null && $baseBulk !== $lowestBulk)
                                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                                        <span>100+ pc Box Price</span>
                                        <span class="font-semibold text-slate-800 tabular-nums">Rs. {{ number_format($baseBulk) }} / pc</span>
                                    </div>
                                @endif
                            @endif

                            @if ($canRetail)
                                <div class="flex items-baseline justify-between gap-2 {{ $lowestBulk !== null ? 'pt-1.5 border-t border-slate-200/70' : '' }}">
                                    <span class="font-semibold text-slate-600">Single-Unit Retail</span>
                                    <span class="text-sm font-bold text-indigo-700 tabular-nums">Rs. {{ number_format($cable->retail_price_pkr) }} / pc</span>
                                </div>
                            @endif

                            @if ($cable->allow_sample_pack && $cable->sample_pack_price_pkr)
                                <div class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200/80 rounded-lg px-2.5 py-1 font-medium">
                                    Shopkeeper Sample Pack: {{ $cable->sample_pack_qty }} pcs for Rs. {{ number_format($cable->sample_pack_price_pkr) }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="px-6 pb-6 pt-0 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold {{ $cable->stock_qty > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                            {{ $cable->stock_qty > 0 ? number_format($cable->stock_qty).' pcs in factory stock' : 'Out of stock' }}
                        </span>
                        <div class="flex items-center gap-2">
                            @if ($cable->stock_qty > 0)
                                @php
                                    $defaultBagQty = $cable->selling_mode === \App\Models\DirectProduct::MODE_WHOLESALE_ONLY
                                        ? (int) $cable->min_order_qty
                                        : ($cable->selling_mode === \App\Models\DirectProduct::MODE_RETAIL_ONLY ? 1 : (int) $cable->min_order_qty);
                                @endphp
                                <button
                                    type="button"
                                    data-add-wholesale-bag
                                    data-bag-slug="{{ $cable->slug }}"
                                    data-bag-qty="{{ $defaultBagQty }}"
                                    class="px-3 py-2 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition cursor-pointer"
                                >
                                    + Add to Bag
                                </button>
                            @endif
                            <a href="{{ route('wholesale.show', $cable->slug) }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition">
                                Configure Order →
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
</div>
@endsection
