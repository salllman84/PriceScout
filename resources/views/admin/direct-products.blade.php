@extends('layouts.admin')

@section('title', 'Direct Cables')
@section('heading', 'First-Party Manufactured Cables & Wholesale Tiers')

@section('content')
@php
    $canManageCatalog = auth()->user()->roleProfile()->can('commerce.manage');
@endphp
{{-- Summary Strip --}}
<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cable SKUs</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($products->count()) }}</div>
        <div class="mt-1 text-xs text-slate-500">Isolated from third-party store scrapers</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Factory Inventory</div>
        <div class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($totalStockUnits) }} pcs</div>
        <div class="mt-1 text-xs text-slate-500">Available for bulk cartons &amp; retail units</div>
    </div>
    <div class="bg-white rounded-2xl border {{ $lowStockCount > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200' }} p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Low-Stock Alerts</div>
        <div class="mt-1 text-2xl font-bold {{ $lowStockCount > 0 ? 'text-amber-700' : 'text-slate-900' }} tabular-nums">{{ number_format($lowStockCount) }}</div>
        <div class="mt-1 text-xs text-slate-500">SKUs at or below restock threshold</div>
    </div>
</section>

{{-- Create / Edit Direct SKU + Bulk Pricing Tiers --}}
@if ($canManageCatalog)
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-base font-bold text-slate-900">
            {{ $editingProduct ? "Edit SKU: {$editingProduct->sku}" : 'Add New Manufactured Cable SKU' }}
        </h2>
        @if ($editingProduct)
            <a href="{{ route('admin.direct-products.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Cancel edit ×</a>
        @endif
    </div>

    <form
        method="POST"
        action="{{ $editingProduct ? route('admin.direct-products.update', $editingProduct) : route('admin.direct-products.store') }}"
        class="space-y-4 text-xs"
    >
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-sku">SKU *</label>
                <input id="dp-sku" type="text" name="sku" value="{{ old('sku', $editingProduct?->sku) }}" required placeholder="PS-CC-100W" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-mono">
            </div>
            <div class="lg:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1" for="dp-title">Product Title *</label>
                <input id="dp-title" type="text" name="title" value="{{ old('title', $editingProduct?->title) }}" required placeholder="Type-C to Type-C 100W E-Marker Cable (1.5m)" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-slug">Slug (auto if blank)</label>
                <input id="dp-slug" type="text" name="slug" value="{{ old('slug', $editingProduct?->slug) }}" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-mono">
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-from">Connector From</label>
                <select id="dp-from" name="connector_from" class="w-full min-h-[38px] px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
                    @foreach ($connectorFromOptions as $opt)
                        <option value="{{ $opt }}" @selected(old('connector_from', $editingProduct?->connector_from) === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-to">Connector To</label>
                <select id="dp-to" name="connector_to" class="w-full min-h-[38px] px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
                    @foreach ($connectorToOptions as $opt)
                        <option value="{{ $opt }}" @selected(old('connector_to', $editingProduct?->connector_to) === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-watt">Wattage (W)</label>
                <input id="dp-watt" type="number" name="power_wattage" value="{{ old('power_wattage', $editingProduct?->power_wattage ?? 33) }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-len">Length (cm)</label>
                <input id="dp-len" type="number" name="length_cm" value="{{ old('length_cm', $editingProduct?->length_cm ?? 100) }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-mat">Material</label>
                <input id="dp-mat" type="text" name="material" value="{{ old('material', $editingProduct?->material ?? 'Braided Nylon') }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-war">Warranty (mo)</label>
                <input id="dp-war" type="number" name="warranty_months" value="{{ old('warranty_months', $editingProduct?->warranty_months ?? 6) }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-mode">Selling Mode</label>
                <select id="dp-mode" name="selling_mode" class="w-full min-h-[38px] px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
                    @foreach ($modes as $mKey => $mLabel)
                        <option value="{{ $mKey }}" @selected(old('selling_mode', $editingProduct?->selling_mode ?? 'wholesale_only') === $mKey)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-moq">Bulk MOQ (pcs)</label>
                <input id="dp-moq" type="number" name="min_order_qty" value="{{ old('min_order_qty', $editingProduct?->min_order_qty ?? 100) }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-retail">Retail Price (PKR)</label>
                <input id="dp-retail" type="number" name="retail_price_pkr" value="{{ old('retail_price_pkr', $editingProduct?->retail_price_pkr) }}" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-cost">Internal Cost (PKR)</label>
                <input id="dp-cost" type="number" name="cost_price_pkr" value="{{ old('cost_price_pkr', $editingProduct?->cost_price_pkr) }}" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-stock">Stock Qty</label>
                <input id="dp-stock" type="number" name="stock_qty" value="{{ old('stock_qty', $editingProduct?->stock_qty ?? 1000) }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1" for="dp-thresh">Low Stock Alert</label>
                <input id="dp-thresh" type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $editingProduct?->low_stock_threshold ?? 100) }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center p-3 rounded-xl bg-slate-50 border border-slate-200/80">
            <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                <input type="hidden" name="allow_sample_pack" value="0">
                <input type="checkbox" name="allow_sample_pack" value="1" @checked(old('allow_sample_pack', $editingProduct?->allow_sample_pack ?? true)) class="rounded border-slate-300 text-indigo-600">
                <span>Allow B2B Sample Pack</span>
            </label>
            <div>
                <label class="block text-[11px] text-slate-600 mb-0.5">Sample Pack Qty</label>
                <input type="number" name="sample_pack_qty" value="{{ old('sample_pack_qty', $editingProduct?->sample_pack_qty ?? 5) }}" class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white">
            </div>
            <div>
                <label class="block text-[11px] text-slate-600 mb-0.5">Sample Pack Total (PKR)</label>
                <input type="number" name="sample_pack_price_pkr" value="{{ old('sample_pack_price_pkr', $editingProduct?->sample_pack_price_pkr) }}" class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white">
            </div>
            <div>
                <label class="block text-[11px] text-slate-600 mb-0.5">Protocols</label>
                <input type="text" name="supported_protocols" value="{{ old('supported_protocols', $editingProduct?->supported_protocols) }}" placeholder="PD 3.0 / QC 4.0" class="w-full min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white">
            </div>
        </div>

        {{-- Dynamic Bulk Price Tiers (3 slots ready cleanly) --}}
        @php
            $existingTiers = $editingProduct ? $editingProduct->orderedTiers->values() : collect();
            $defaultTiers = [
                ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 250, 'pack_label' => 'Box (100 pcs)'],
                ['min_qty' => 200, 'max_qty' => 499, 'unit_price_pkr' => 225, 'pack_label' => 'Pack (200 pcs)'],
                ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 200, 'pack_label' => 'Master Carton (500 pcs)'],
            ];
        @endphp
        <div class="space-y-2">
            <div class="font-bold text-slate-800">Wholesale Bulk Price Tiers</div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @for ($i = 0; $i < 3; $i++)
                    @php
                        $tier = $existingTiers->get($i);
                        $def = $defaultTiers[$i];
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 space-y-2">
                        <div class="text-[11px] font-bold text-slate-500 uppercase">Tier {{ $i + 1 }}</div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="tiers[{{ $i }}][min_qty]" value="{{ old("tiers.{$i}.min_qty", $tier ? $tier->min_qty : ($editingProduct ? '' : $def['min_qty'])) }}" placeholder="Min qty" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            <input type="number" name="tiers[{{ $i }}][max_qty]" value="{{ old("tiers.{$i}.max_qty", $tier ? $tier->max_qty : ($editingProduct ? '' : $def['max_qty'])) }}" placeholder="Max qty (opt)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="tiers[{{ $i }}][unit_price_pkr]" value="{{ old("tiers.{$i}.unit_price_pkr", $tier ? $tier->unit_price_pkr : ($editingProduct ? '' : $def['unit_price_pkr'])) }}" placeholder="Unit PKR" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                            <input type="text" name="tiers[{{ $i }}][pack_label]" value="{{ old("tiers.{$i}.pack_label", $tier ? $tier->pack_label : ($editingProduct ? '' : $def['pack_label'])) }}" placeholder="Pack Label" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        {{-- Cable Image Preset Picker + Live Preview --}}
        @php
            $currentImage = old('image_url', $editingProduct?->resolvedImageUrl() ?? '/images/cables/usb-a-to-type-c.svg');
            $presetPaths = array_column($imagePresets ?? [], 'path');
            $selectedPreset = in_array($currentImage, $presetPaths, true) ? $currentImage : 'custom';
        @endphp
        <div
            data-cable-image-picker
            data-cable-presets='@json($imagePresets ?? [])'
            class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center p-3.5 rounded-xl bg-slate-50 border border-slate-200/80"
        >
            <div class="sm:col-span-3 flex items-center justify-center rounded-xl bg-white border border-slate-200 p-2 h-24">
                <img
                    src="{{ $currentImage }}"
                    alt="Cable visual preview"
                    data-cable-image-preview
                    class="max-h-20 w-auto object-contain {{ $currentImage ? '' : 'hidden' }}"
                >
            </div>
            <div class="sm:col-span-4">
                <label for="dp-image-preset" class="block text-[11px] font-semibold text-slate-700 mb-1">Cable Visual Preset</label>
                <select id="dp-image-preset" data-cable-image-select class="w-full min-h-[38px] px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white">
                    @foreach ($imagePresets ?? [] as $pairKey => $preset)
                        <option value="{{ $preset['path'] }}" @selected($selectedPreset === $preset['path'])>{{ $preset['label'] }}</option>
                    @endforeach
                    <option value="custom" @selected($selectedPreset === 'custom')>Custom Image URL (HTTPS)</option>
                </select>
            </div>
            <div class="sm:col-span-5">
                <label for="dp-image-url" class="block text-[11px] font-semibold text-slate-700 mb-1">Active Image Path or Custom HTTPS URL</label>
                <input id="dp-image-url" type="text" name="image_url" value="{{ $currentImage }}" data-cable-image-input placeholder="/images/cables/usb-a-to-type-c.svg or https://..." class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-mono">
            </div>
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">
            {{ $editingProduct ? 'Save SKU Changes' : 'Create Direct Cable SKU' }}
        </button>
    </form>
</section>
@endif

{{-- SKU Inventory & 1-Click Selling Mode Management --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
        <h2 class="text-base font-bold text-slate-900">Active Cable Inventory &amp; Margin Matrix</h2>
        <a href="{{ route('wholesale.index') }}" target="_blank" class="text-xs font-semibold text-indigo-600 hover:underline">
            View Public Storefront ↗
        </a>
    </div>

    <div class="divide-y divide-slate-100">
        @foreach ($products as $skuItem)
            @php
                $margin = $canManageCatalog ? $skuItem->internalGrossMarginPercent() : null;
                $lowestBulk = $skuItem->lowestBulkPricePkr();
            @endphp
            <article class="p-5 text-xs">
                {{-- Top Row: Product Identity & Secondary Actions --}}
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="flex items-start gap-4 min-w-0 flex-1">
                        <div class="w-20 h-20 shrink-0 rounded-xl border border-slate-200 bg-slate-50 p-1.5 flex items-center justify-center">
                            <img
                                src="{{ $skuItem->resolvedImageUrl() }}"
                                alt="{{ $skuItem->title }}"
                                class="max-h-full max-w-full object-contain"
                            >
                        </div>

                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-bold">{{ $skuItem->sku }}</span>
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200 font-semibold">
                                    {{ $skuItem->connectorPairLabel() }} · {{ $skuItem->power_wattage }}W
                                </span>
                                <span class="px-2 py-0.5 rounded font-semibold {{ $skuItem->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $skuItem->is_active ? 'Active' : 'Paused' }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 font-semibold">
                                    {{ $skuItem->modeLabel() }}
                                </span>
                            </div>

                            <h3 class="text-base font-semibold text-slate-900 leading-snug">
                                {{ $skuItem->title }}
                            </h3>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                <span>Lowest Bulk: <strong class="text-slate-900 tabular-nums">{{ $lowestBulk ? 'Rs. '.number_format($lowestBulk) : '—' }}</strong></span>
                                <span>Retail: <strong class="text-slate-900 tabular-nums">{{ $skuItem->retail_price_pkr ? 'Rs. '.number_format($skuItem->retail_price_pkr) : 'Off' }}</strong></span>
                                <span>MOQ: <strong class="text-slate-900 tabular-nums">{{ number_format($skuItem->min_order_qty) }} pcs</strong></span>
                                @if ($margin !== null)
                                    <span class="text-emerald-700 font-semibold tabular-nums">Internal Margin: {{ $margin }}% (Cost Rs. {{ number_format($skuItem->cost_price_pkr) }})</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a
                            href="{{ route('wholesale.show', $skuItem->slug) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="h-9 inline-flex items-center px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-indigo-700 whitespace-nowrap transition"
                        >
                            View Live ↗
                        </a>

                        @if ($canManageCatalog)
                            <a
                                href="{{ route('admin.direct-products.edit', $skuItem) }}"
                                class="h-9 inline-flex items-center px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700 whitespace-nowrap transition"
                            >
                                Edit
                            </a>

                            <form method="POST" action="{{ route('admin.direct-products.toggle', $skuItem) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700 whitespace-nowrap transition cursor-pointer"
                                >
                                    {{ $skuItem->is_active ? 'Pause' : 'Activate' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Bottom Control Bar: Left = Selling Mode (commerce.manage) | Right = Warehouse Stock --}}
                <div class="mt-4 pt-3 border-t border-slate-100 bg-slate-50/70 -mx-5 -mb-5 px-5 py-3 flex flex-col lg:flex-row lg:items-end justify-between gap-3">
                    @if ($canManageCatalog)
                        <form method="POST" action="{{ route('admin.direct-products.selling-mode', $skuItem) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <div>
                                <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">
                                    Selling Mode
                                </label>
                                <select name="selling_mode" class="h-9 px-2.5 rounded-lg border border-slate-200 bg-white font-semibold text-slate-800">
                                    @foreach ($modes as $mKey => $mLabel)
                                        <option value="{{ $mKey }}" @selected($skuItem->selling_mode === $mKey)>{{ $mLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">
                                    Retail Price (PKR)
                                </label>
                                <input
                                    type="number"
                                    name="retail_price_pkr"
                                    value="{{ $skuItem->retail_price_pkr }}"
                                    placeholder="Retail PKR"
                                    class="h-9 w-28 px-2.5 rounded-lg border border-slate-200 bg-white tabular-nums text-slate-900"
                                >
                            </div>
                            <button
                                type="submit"
                                class="h-9 px-3.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold whitespace-nowrap cursor-pointer transition"
                            >
                                Switch Mode
                            </button>
                        </form>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('admin.direct-products.stock', $skuItem) }}"
                        class="flex flex-wrap items-end gap-2 {{ $canManageCatalog ? '' : 'lg:ml-auto' }}"
                    >
                        @csrf
                        @if ($skuItem->isLowStock())
                            <span class="h-9 inline-flex items-center px-2.5 rounded-lg bg-amber-100 text-amber-800 border border-amber-200 font-bold whitespace-nowrap">
                                Low Stock ({{ number_format($skuItem->low_stock_threshold) }} min)
                            </span>
                        @endif
                        <div>
                            <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">
                                Stock Qty
                            </label>
                            <input
                                type="number"
                                name="stock_qty"
                                value="{{ $skuItem->stock_qty }}"
                                class="h-9 w-28 px-2.5 rounded-lg border border-slate-200 bg-white tabular-nums font-semibold text-slate-900"
                            >
                        </div>
                        <button
                            type="submit"
                            class="h-9 px-3.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold whitespace-nowrap cursor-pointer transition"
                        >
                            Update Stock
                        </button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection
