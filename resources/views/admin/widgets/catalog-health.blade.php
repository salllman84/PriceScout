<section aria-label="{{ $widget->title() }}" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Active Products</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($data['active_products']) }}</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Active Listings</div>
        <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($data['active_listings']) }}</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Multi-Store Matches</div>
        <div class="mt-1 text-2xl font-bold text-indigo-700 tabular-nums">{{ number_format($data['multi_store_matches']) }}</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Active Price Drops</div>
        <div class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($data['active_price_drops']) }}</div>
    </div>
</section>
