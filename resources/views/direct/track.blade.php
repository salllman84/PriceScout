@extends('layouts.app')

@section('title', 'Track Wholesale & Retail Cable Order | PriceScout')
@section('meta_description', 'Check dispatch status and courier tracking for PriceScout factory-direct wholesale and retail cable orders without login.')
@section('canonical_url', route('order.track'))

@section('content')
<div class="max-w-2xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6 flex-1">
    <header class="text-center space-y-2">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Track Your Direct Cable Order</h1>
        <p class="text-sm text-slate-600">Enter your Order Number and the WhatsApp mobile number used at checkout. No account needed.</p>
    </header>

    <form method="POST" action="{{ route('order.track.lookup') }}" class="bg-white rounded-3xl border border-slate-200 p-6 shadow-xs space-y-4 text-sm">
        @csrf
        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="track-order-number" class="block text-xs font-semibold text-slate-700 mb-1">Order Number</label>
                <input
                    id="track-order-number"
                    type="text"
                    name="order_number"
                    value="{{ old('order_number', $orderNumberInput) }}"
                    required
                    placeholder="PS-2026-0001"
                    class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 font-mono uppercase"
                >
            </div>
            <div>
                <label for="track-phone" class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp Mobile</label>
                <input
                    id="track-phone"
                    type="text"
                    name="phone_whatsapp"
                    value="{{ old('phone_whatsapp', $phoneInput) }}"
                    required
                    placeholder="0300-1234567 or +923001234567"
                    class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900"
                >
            </div>
        </div>

        <button type="submit" class="w-full min-h-[44px] rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer transition">
            Lookup Order Status
        </button>
    </form>

    @if ($searched && $order === null)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 text-center">
            No matching order was found for that Order Number &amp; WhatsApp combination.
        </div>
    @elseif ($order !== null)
        <section class="bg-white rounded-3xl border border-slate-200 p-6 shadow-xs space-y-4 text-xs sm:text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <div class="font-mono font-bold text-indigo-700 text-base">{{ $order->order_number }}</div>
                    <div class="text-xs text-slate-500">Placed {{ $order->created_at?->diffForHumans() }}</div>
                </div>
                <span class="px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 text-xs font-bold uppercase">
                    {{ $order->statusLabel() }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <div class="text-slate-500">Payment Method</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $order->paymentLabel() }} ({{ strtoupper($order->payment_status) }})</div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <div class="text-slate-500">Courier / Tracking</div>
                    <div class="font-semibold text-slate-900 mt-0.5">
                        {{ $order->courier_name ?: 'Awaiting dispatch' }}
                        @if ($order->tracking_number)
                            · <span class="font-mono">{{ $order->tracking_number }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden text-xs">
                @foreach ($order->items as $item)
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <span class="font-medium text-slate-800">{{ $item->product_title_snapshot }} ({{ number_format($item->quantity) }} pcs)</span>
                        <span class="font-bold text-emerald-700 tabular-nums">Rs. {{ number_format($item->line_total_pkr) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
