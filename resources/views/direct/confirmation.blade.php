@extends('layouts.app')

@section('title', "Order {$order->order_number} Confirmed | PriceScout Direct")
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="max-w-3xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 flex-1">
    <section class="bg-white rounded-3xl border border-emerald-200 shadow-xs p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold uppercase">Order Received</span>
                <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">
                    Order <span class="font-mono text-indigo-700">{{ $order->order_number }}</span>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Save your Order Number &amp; WhatsApp phone ({{ $order->phone_whatsapp }}) to track dispatch anytime without login.</p>
            </div>
            <div class="text-left sm:text-right">
                <div class="text-xs text-slate-500">Order Type</div>
                <div class="text-sm font-bold text-slate-900 uppercase">{{ str_replace('_', ' ', $order->order_type) }}</div>
            </div>
        </div>

        <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden text-xs sm:text-sm">
            @foreach ($order->items as $item)
                <div class="p-4 flex items-center justify-between gap-3 bg-white">
                    <div>
                        <div class="font-bold text-slate-900">{{ $item->product_title_snapshot }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            SKU {{ $item->sku_snapshot }} · {{ number_format($item->quantity) }} pcs @ Rs. {{ number_format($item->unit_price_pkr) }}
                            @if ($item->applied_tier_label)
                                ({{ $item->applied_tier_label }})
                            @endif
                        </div>
                    </div>
                    <div class="font-extrabold text-emerald-700 tabular-nums shrink-0">
                        Rs. {{ number_format($item->line_total_pkr) }}
                    </div>
                </div>
            @endforeach
            <div class="p-4 bg-slate-50 flex items-center justify-between font-bold text-slate-900">
                <span>Total Payable ({{ $order->paymentLabel() }})</span>
                <span class="text-lg text-emerald-700 tabular-nums">Rs. {{ number_format($order->total_pkr) }}</span>
            </div>
        </div>

        @if ($order->payment_method !== \App\Models\DirectOrder::PAYMENT_COD)
            <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs sm:text-sm text-amber-900 space-y-1">
                <div class="font-bold">Bank Transfer / Advance Instructions</div>
                <p class="whitespace-pre-line text-xs text-amber-800">{{ $bankDetails }}</p>
            </div>
        @endif

        <div class="text-xs text-slate-600 space-y-1">
            <div><strong>Recipient:</strong> {{ $order->customer_name }} @if($order->shop_name)({{ $order->shop_name }})@endif</div>
            <div><strong>Shipping:</strong> {{ $order->shipping_address }}, {{ $order->city }}</div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <a href="{{ route('order.track') }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold transition">
                Track This Order →
            </a>
            <a href="{{ route('wholesale.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold transition">
                Back to Wholesale Catalog
            </a>
        </div>
    </section>
</div>
@endsection
