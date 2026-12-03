<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wholesale Invoice — {{ $order->order_number }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .invoice-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased py-8 px-4">
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- Screen-only Action Toolbar --}}
        <div class="no-print flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200 px-5 py-3 shadow-xs">
            <div class="text-xs font-semibold text-slate-600">
                Commercial Wholesale &amp; Dispatch Invoice · {{ $order->order_number }}
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.orders.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    ← Back to Orders
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer"
                >
                    Print / Save as PDF
                </button>
            </div>
        </div>

        {{-- Printable Invoice Sheet --}}
        <main class="invoice-sheet bg-white rounded-2xl border border-slate-200 shadow-sm p-8 sm:p-10 space-y-8">
            {{-- Top Branding & Metadata --}}
            <header class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 border-b border-slate-200 pb-6">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-extrabold tracking-wide uppercase">
                            PriceScout Direct
                        </span>
                        <span class="text-xs font-semibold text-indigo-700 uppercase tracking-wide">
                            Factory Direct Cables
                        </span>
                    </div>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        Commercial &amp; Wholesale Invoice
                    </h1>
                    <p class="text-xs text-slate-600">
                        Direct Factory Dispatch · Support WhatsApp: <strong>{{ $whatsappNumber ?: 'Configured in Desk' }}</strong>
                    </p>
                </div>

                <div class="sm:text-right space-y-1 text-xs">
                    <div class="text-slate-500 uppercase tracking-wide font-semibold">Invoice / Order #</div>
                    <div class="text-lg font-mono font-extrabold text-slate-900">{{ $order->order_number }}</div>
                    <div class="text-slate-600">Issued: {{ $order->created_at?->format('d M Y, h:i A') }}</div>
                    <div class="pt-1">
                        <span class="inline-block px-2.5 py-0.5 rounded-full border font-semibold {{ $order->state()->badgeClasses() }}">
                            {{ $order->state()->label() }}
                        </span>
                    </div>
                </div>
            </header>

            {{-- Buyer / Dispatch Grid --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Billed &amp; Dispatched To</div>
                    @if ($order->shop_name)
                        <div class="text-sm font-bold text-slate-900">{{ $order->shop_name }}</div>
                    @endif
                    <div class="font-semibold text-slate-800">Attn: {{ $order->customer_name }}</div>
                    <div class="text-slate-600">WhatsApp / Phone: <strong>{{ $order->phone_whatsapp }}</strong></div>
                    <div class="text-slate-600">City: {{ $order->city }}</div>
                    <div class="text-slate-700 leading-relaxed">{{ $order->shipping_address }}</div>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Order &amp; Settlement Terms</div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Order Channel:</span>
                        <span class="font-semibold text-slate-900 uppercase">{{ str_replace('_', ' ', $order->order_type) }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Payment Method:</span>
                        <span class="font-semibold text-slate-900">{{ $order->paymentLabel() }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Payment Status:</span>
                        <span class="font-bold text-slate-900 uppercase">{{ $order->payment_status }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Courier Service:</span>
                        <span class="font-semibold text-slate-900">{{ $order->courier_name ?: 'Factory Dispatch Pending' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tracking / CN #:</span>
                        <span class="font-mono font-semibold text-slate-900">{{ $order->tracking_number ?: '—' }}</span>
                    </div>
                </div>
            </section>

            {{-- Line Items Table --}}
            <section class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-y border-slate-200 bg-slate-50 text-[11px] uppercase tracking-wide text-slate-600">
                            <th class="py-2.5 px-3 font-semibold">#</th>
                            <th class="py-2.5 px-3 font-semibold">SKU</th>
                            <th class="py-2.5 px-3 font-semibold">Product Description</th>
                            <th class="py-2.5 px-3 font-semibold">Pricing Tier</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Qty</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Unit Rate (PKR)</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Amount (PKR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $idx => $item)
                            <tr>
                                <td class="py-3 px-3 text-slate-500 tabular-nums">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $item->sku_snapshot }}</td>
                                <td class="py-3 px-3 font-medium text-slate-900">{{ $item->product_title_snapshot }}</td>
                                <td class="py-3 px-3 text-slate-600 whitespace-nowrap">{{ $item->applied_tier_label ?: 'Standard' }}</td>
                                <td class="py-3 px-3 text-right font-semibold tabular-nums">{{ number_format($item->quantity) }}</td>
                                <td class="py-3 px-3 text-right tabular-nums">Rs. {{ number_format($item->unit_price_pkr) }}</td>
                                <td class="py-3 px-3 text-right font-bold text-slate-900 tabular-nums">Rs. {{ number_format($item->line_total_pkr) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            {{-- Totals & Bank Instructions --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-200 text-xs">
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-indigo-800">Bank Transfer / Settlement Instructions</div>
                    <div class="text-slate-700 leading-relaxed">{!! nl2br(e($bankDetails)) !!}</div>
                </div>

                <div class="flex flex-col justify-end space-y-2 sm:pl-8">
                    <div class="flex justify-between text-slate-600">
                        <span>Merchandise Subtotal</span>
                        <span class="font-semibold text-slate-900 tabular-nums">Rs. {{ number_format($order->subtotal_pkr) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Freight / Courier Charges</span>
                        <span class="font-semibold text-slate-900 tabular-nums">
                            {{ $order->shipping_fee_pkr > 0 ? 'Rs. '.number_format($order->shipping_fee_pkr) : 'Free / Included' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-baseline border-t border-slate-200 pt-2 text-base font-extrabold text-slate-900">
                        <span>Invoice Total</span>
                        <span class="tabular-nums">Rs. {{ number_format($order->total_pkr) }}</span>
                    </div>
                </div>
            </section>

            <footer class="pt-4 border-t border-slate-100 text-[11px] text-slate-500 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <span>PriceScout Direct Factory Dispatch — Wholesale &amp; Retail Cable Fulfillment</span>
                <span>Public Order Tracking: {{ route('order.track', ['order_number' => $order->order_number]) }}</span>
            </footer>
        </main>
    </div>
</body>
</html>
