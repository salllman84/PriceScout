@php
    $canSeeProfit = auth()->user()?->roleProfile()->can('commerce.manage') ?? false;
@endphp
<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <p class="text-xs text-slate-500">First-party manufactured cables, warehouse fulfillment queue &amp; stock alerts</p>
        </div>
        <div class="flex items-center gap-3 text-xs font-semibold">
            <a href="{{ route('admin.orders.index') }}" class="text-indigo-600 hover:text-indigo-700">Direct orders →</a>
        </div>
    </div>

    <div class="grid grid-cols-2 {{ $canSeeProfit ? 'sm:grid-cols-3 lg:grid-cols-5' : 'sm:grid-cols-4' }} gap-3 text-xs">
        <div class="rounded-xl {{ $data['pending_orders'] > 0 ? 'bg-amber-50 border-amber-200' : 'bg-slate-50 border-slate-100' }} border p-3">
            <div class="{{ $data['pending_orders'] > 0 ? 'text-amber-800 font-semibold' : 'text-slate-500' }}">Pending Orders</div>
            <div class="mt-0.5 text-lg font-bold {{ $data['pending_orders'] > 0 ? 'text-amber-900' : 'text-slate-900' }} tabular-nums">
                {{ number_format($data['pending_orders']) }}
            </div>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">Confirmed / Packing</div>
            <div class="mt-0.5 text-lg font-bold text-indigo-700 tabular-nums">{{ number_format($data['in_progress_orders']) }}</div>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">30d Cables Sold</div>
            <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($data['sold_30d_units']) }} pcs</div>
        </div>

        <div class="rounded-xl bg-emerald-50 border border-emerald-200/80 p-3">
            <div class="text-emerald-800">30d Direct Revenue</div>
            <div class="mt-0.5 text-lg font-bold text-emerald-900 tabular-nums">Rs. {{ number_format($data['revenue_30d_pkr']) }}</div>
        </div>

        @if ($canSeeProfit && array_key_exists('gross_profit_30d_pkr', $data) && $data['gross_profit_30d_pkr'] !== null)
            <div class="rounded-xl bg-indigo-50 border border-indigo-200/80 p-3">
                <div class="text-indigo-800 font-semibold">30d Direct Gross Profit</div>
                <div class="mt-0.5 text-lg font-bold text-indigo-950 tabular-nums">
                    Rs. {{ number_format($data['gross_profit_30d_pkr']) }}
                </div>
                @if ($data['net_margin_30d_percent'] !== null)
                    <div class="text-[11px] font-semibold text-indigo-700 tabular-nums">
                        Net Margin: {{ number_format((float) $data['net_margin_30d_percent'], 1) }}%
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if ($data['low_stock_skus'] !== [])
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 space-y-1.5 text-xs">
            <div class="font-bold text-amber-900 uppercase tracking-wide text-[11px]">Low-Stock Cable Alerts</div>
            <div class="divide-y divide-amber-200/60">
                @foreach ($data['low_stock_skus'] as $skuAlert)
                    <div class="py-1 flex items-center justify-between gap-2">
                        <span class="font-medium text-slate-800 truncate">
                            <span class="font-mono font-bold">{{ $skuAlert['sku'] }}</span> — {{ $skuAlert['title'] }}
                        </span>
                        <span class="font-bold text-rose-700 shrink-0 tabular-nums">
                            {{ number_format($skuAlert['stock_qty']) }} / {{ number_format($skuAlert['low_stock_threshold']) }} pcs
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
