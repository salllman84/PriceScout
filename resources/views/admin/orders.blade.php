@extends('layouts.admin')

@php
    $canManageOrders = auth()->user()->roleProfile()->can('commerce.orders.manage');
    $canExportInvoices = auth()->user()->roleProfile()->can('commerce.invoices.export');
    $canSeeProfit = auth()->user()->roleProfile()->can('commerce.manage');
    $totalCount = array_sum($counts);
@endphp

@section('title', 'Direct Orders & Fulfillment')
@section('heading', 'Direct Cable Orders & Courier Fulfillment Queue')

@section('content')
@if (! empty($transitionError))
    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
        {{ $transitionError }}
    </div>
@endif

@if ($canSeeProfit && ! empty($profitSummary))
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="font-semibold uppercase tracking-wide text-slate-500">30-Day Costed Revenue</div>
            <div class="mt-1 text-xl font-extrabold text-slate-900 tabular-nums">Rs. {{ number_format($profitSummary['costed_revenue_pkr']) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 shadow-xs">
            <div class="font-semibold uppercase tracking-wide text-indigo-700">30-Day Direct Gross Profit</div>
            <div class="mt-1 text-xl font-extrabold text-indigo-950 tabular-nums">Rs. {{ number_format($profitSummary['gross_profit_pkr']) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-xs">
            <div class="font-semibold uppercase tracking-wide text-emerald-700">30-Day Net Margin</div>
            <div class="mt-1 text-xl font-extrabold text-emerald-900 tabular-nums">
                {{ $profitSummary['net_margin_percent'] !== null ? number_format((float) $profitSummary['net_margin_percent'], 1).'%' : '—' }}
            </div>
        </div>
    </section>
@endif

{{-- Order Lifecycle Stage Tabs --}}
<section class="flex flex-wrap items-center gap-2">
    <a
        href="{{ route('admin.orders.index', array_filter(['order_type' => $activeOrderType !== 'all' ? $activeOrderType : null, 'payment_status' => $activePaymentStatus !== 'all' ? $activePaymentStatus : null, 'q' => $searchTerm !== '' ? $searchTerm : null])) }}"
        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $activeStatus === 'all' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
    >
        All ({{ number_format($totalCount) }})
    </a>

    @foreach ($states as $state)
        @php
            $count = (int) ($counts[$state->key()] ?? 0);
        @endphp
        <a
            href="{{ route('admin.orders.index', array_filter(['status' => $state->key(), 'order_type' => $activeOrderType !== 'all' ? $activeOrderType : null, 'payment_status' => $activePaymentStatus !== 'all' ? $activePaymentStatus : null, 'q' => $searchTerm !== '' ? $searchTerm : null])) }}"
            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $activeStatus === $state->key() ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
        >
            {{ $state->label() }} ({{ number_format($count) }})
        </a>
    @endforeach
</section>

{{-- Filter Bar & Polymorphic Courier CSV Export --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-2 text-xs flex-1">
        @if ($activeStatus !== 'all')
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        @endif

        <input
            type="text"
            name="q"
            value="{{ $searchTerm }}"
            placeholder="Search order #, shop, customer, WhatsApp, city..."
            class="min-w-[220px] flex-1 sm:flex-none px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"
        >

        <select name="order_type" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-medium">
            <option value="all" @selected($activeOrderType === 'all')>All Types</option>
            <option value="wholesale" @selected($activeOrderType === 'wholesale')>Wholesale Bulk</option>
            <option value="retail" @selected($activeOrderType === 'retail')>Single Retail</option>
            <option value="sample_pack" @selected($activeOrderType === 'sample_pack')>Sample Pack</option>
        </select>

        <select name="payment_status" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-medium">
            <option value="all" @selected($activePaymentStatus === 'all')>All Payments</option>
            @foreach ($paymentStatuses as $pKey => $pLabel)
                <option value="{{ $pKey }}" @selected($activePaymentStatus === $pKey)>{{ $pLabel }}</option>
            @endforeach
        </select>

        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
            Filter
        </button>

        @if ($activeStatus !== 'all' || $activeOrderType !== 'all' || $activePaymentStatus !== 'all' || $searchTerm !== '')
            <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">
                Reset
            </a>
        @endif
    </form>

    @if ($canExportInvoices)
        <a
            href="{{ route('admin.orders.export-dispatch', request()->query()) }}"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0"
        >
            Export Courier Dispatch CSV
        </a>
    @endif
</section>

{{-- Orders Queue --}}
<section class="space-y-4">
    @forelse ($orders as $order)
        @php
            $state = $order->state();
            $allowed = $state->allowedTransitions();
            $paymentBadge = match ($order->payment_status) {
                \App\Models\DirectOrder::PAYMENT_STATUS_PAID => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                \App\Models\DirectOrder::PAYMENT_STATUS_PARTIAL => 'bg-amber-100 text-amber-800 border-amber-200',
                default => 'bg-slate-100 text-slate-700 border-slate-200',
            };
        @endphp
        <article class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4 text-xs">
            {{-- Header Row --}}
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono font-bold">
                            {{ $order->order_number }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full border font-semibold {{ $state->badgeClasses() }}">
                            {{ $state->label() }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200 font-semibold uppercase tracking-wide text-[10px]">
                            {{ str_replace('_', ' ', $order->order_type) }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md border font-semibold {{ $paymentBadge }}">
                            {{ $paymentStatuses[$order->payment_status] ?? ucfirst($order->payment_status) }}
                        </span>
                        <span class="text-slate-500">
                            {{ $order->created_at?->format('d M Y, H:i') }}
                        </span>
                    </div>

                    <div class="text-sm font-bold text-slate-900">
                        {{ $order->shop_name ?: $order->customer_name }}
                        @if ($order->shop_name)
                            <span class="text-xs font-normal text-slate-500">({{ $order->customer_name }})</span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-600">
                        <span>WhatsApp: <strong class="text-slate-800">{{ $order->phone_whatsapp }}</strong></span>
                        <span>City: <strong class="text-slate-800">{{ $order->city }}</strong></span>
                        <span>Payment: <strong class="text-slate-800">{{ $order->paymentLabel() }}</strong></span>
                        @if ($order->courier_name || $order->tracking_number)
                            <span class="text-indigo-700 font-semibold">
                                Courier: {{ $order->courier_name ?: 'TBD' }}
                                @if ($order->tracking_number)
                                    · Tracking #{{ $order->tracking_number }}
                                @endif
                            </span>
                        @endif
                    </div>

                    <div class="text-slate-600">
                        <span class="font-semibold text-slate-700">Address:</span> {{ $order->shipping_address }}
                    </div>

                    @if ($order->customer_notes)
                        <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-1.5 text-slate-700">
                            <span class="font-semibold">Buyer Note:</span> {{ $order->customer_notes }}
                        </div>
                    @endif
                </div>

                <div class="flex flex-col sm:items-end justify-between gap-2 shrink-0">
                    <div class="sm:text-right">
                        <div class="text-[11px] uppercase tracking-wide font-semibold text-slate-500">Order Total</div>
                        <div class="text-xl font-extrabold text-slate-900 tabular-nums">Rs. {{ number_format($order->total_pkr) }}</div>
                        <div class="text-[11px] text-slate-500 tabular-nums">
                            Subtotal Rs. {{ number_format($order->subtotal_pkr) }} · Shipping {{ $order->shipping_fee_pkr > 0 ? 'Rs. '.number_format($order->shipping_fee_pkr) : 'Free' }}
                        </div>
                    </div>

                    @if ($canExportInvoices)
                        <a
                            href="{{ route('admin.orders.invoice', $order) }}"
                            target="_blank"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold"
                        >
                            Printable Invoice ↗
                        </a>
                    @endif
                </div>
            </div>

            {{-- Ordered SKUs --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="py-1.5 pr-3 font-semibold">SKU</th>
                            <th class="py-1.5 pr-3 font-semibold">Cable Product</th>
                            <th class="py-1.5 pr-3 font-semibold">Tier</th>
                            <th class="py-1.5 pr-3 font-semibold text-right">Qty</th>
                            <th class="py-1.5 pr-3 font-semibold text-right">Unit Price</th>
                            <th class="py-1.5 font-semibold text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-2 pr-3 font-mono font-semibold text-slate-800 whitespace-nowrap">{{ $item->sku_snapshot }}</td>
                                <td class="py-2 pr-3 font-medium text-slate-900">{{ $item->product_title_snapshot }}</td>
                                <td class="py-2 pr-3 text-slate-600 whitespace-nowrap">{{ $item->applied_tier_label ?: 'Standard' }}</td>
                                <td class="py-2 pr-3 text-right font-semibold tabular-nums">{{ number_format($item->quantity) }} pcs</td>
                                <td class="py-2 pr-3 text-right text-slate-700 tabular-nums">Rs. {{ number_format($item->unit_price_pkr) }}</td>
                                <td class="py-2 text-right font-bold text-slate-900 tabular-nums">Rs. {{ number_format($item->line_total_pkr) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Fulfillment Actions: Payment/Courier Update + Order Stage Actions --}}
            @if ($canManageOrders)
                <div class="pt-4 border-t border-slate-100 space-y-4">
                    @if ($order->status !== \App\Models\DirectOrder::STATUS_CANCELLED)
                        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="space-y-1.5">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3 items-end">
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">Payment Status</label>
                                    <select name="payment_status" class="w-full min-h-[36px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 font-semibold">
                                        @foreach ($paymentStatuses as $pKey => $pLabel)
                                            <option value="{{ $pKey }}" @selected($order->payment_status === $pKey)>{{ $pLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">Courier</label>
                                    <input type="text" name="courier_name" value="{{ $order->courier_name }}" placeholder="TCS / Leopards / Daewoo" class="w-full min-h-[36px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">Tracking #</label>
                                    <input type="text" name="tracking_number" value="{{ $order->tracking_number }}" placeholder="CN / Waybill #" class="w-full min-h-[36px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500 mb-1 whitespace-nowrap">Private Team Note</label>
                                    <input type="text" name="internal_notes" value="{{ $order->internal_notes }}" placeholder="Private note for staff only (optional)" class="w-full min-h-[36px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50">
                                </div>
                                <div>
                                    <button type="submit" class="w-full min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer whitespace-nowrap">
                                        Save Dispatch Info
                                    </button>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400">
                                Optional — enter CN/Waybill # from TCS/Leopards receipt after drop-off
                            </p>
                        </form>
                    @else
                        <div class="rounded-xl border border-rose-200 bg-rose-50/70 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-rose-900">
                            <span>
                                <strong>Order Cancelled</strong> — stock has been restored to warehouse inventory.
                                @if ($order->internal_notes)
                                    <span class="text-rose-700 ml-1">Private Team Note: {{ $order->internal_notes }}</span>
                                @endif
                            </span>
                        </div>
                    @endif

                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Order Stage Actions:</span>
                            <span class="px-2.5 py-0.5 rounded-full border font-semibold {{ $state->badgeClasses() }}">
                                {{ $state->label() }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @forelse ($allowed as $nextKey)
                                @php
                                    $nextState = \App\Domain\Commerce\States\OrderStateFactory::make($nextKey);
                                    $isCancel = $nextKey === \App\Models\DirectOrder::STATUS_CANCELLED;
                                    $isRestore = $order->status === \App\Models\DirectOrder::STATUS_CANCELLED
                                        && $nextKey === \App\Models\DirectOrder::STATUS_PENDING;
                                @endphp
                                <form method="POST" action="{{ route('admin.orders.transition', $order) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $nextKey }}">
                                    <button
                                        type="submit"
                                        class="px-3.5 py-2 rounded-xl font-semibold cursor-pointer transition whitespace-nowrap {{ $isCancel ? 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : ($isRestore ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white') }}"
                                    >
                                        {{ $isRestore ? 'Restore Order' : 'Move to '.$nextState->label() }}
                                    </button>
                                </form>
                            @empty
                                <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-500 font-semibold">
                                    Terminal Stage
                                </span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </article>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            No direct cable orders match the active filters.
        </div>
    @endforelse
</section>

@if ($orders->hasPages())
    <div>
        {{ $orders->links() }}
    </div>
@endif
@endsection
