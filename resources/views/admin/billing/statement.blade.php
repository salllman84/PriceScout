<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Billing Statement — {{ $store->name }} ({{ strtoupper($statement->range) }}) | PriceScout</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-4 sm:p-8 print:bg-white print:p-0">
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- Top Action Bar (Hidden in Print/PDF) --}}
        @php
            $isMerchantRoute = request()->routeIs('partner.*') || auth()->user()?->roleProfile()->key() === 'merchant';
            $backRoute = $isMerchantRoute ? route('partner.analytics') : route('admin.analytics.index');
            $csvRoute = $isMerchantRoute
                ? route('partner.statement', ['range' => $statement->range, 'format' => 'csv'])
                : route('admin.analytics.statement', ['store' => $store, 'range' => $statement->range, 'format' => 'csv']);
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ $backRoute }}" class="text-xs font-semibold text-indigo-700 hover:text-indigo-800">
                ← Back to Analytics
            </a>
            <div class="flex items-center gap-2">
                <a
                    href="{{ $csvRoute }}"
                    class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700"
                >
                    Download CSV Statement
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer"
                >
                    Print / Save PDF
                </button>
            </div>
        </div>

        {{-- Invoice Card --}}
        <article class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 sm:p-10 space-y-8 print:border-none print:shadow-none">
            <header class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white font-bold text-sm">P</span>
                        <span class="text-xl font-extrabold tracking-tight text-slate-900">PriceScout</span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">B2B Merchant Referral &amp; CPC Billing Statement</p>
                    <p class="text-xs text-slate-500">Generated {{ $statement->generatedAt->format('M j, Y H:i T') }}</p>
                </div>

                <div class="sm:text-right space-y-1">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Partner Store</div>
                    <div class="text-lg font-bold text-slate-900 flex sm:justify-end items-center gap-2">
                        <span>{{ $store->name }}</span>
                        @if ($store->is_verified_partner)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Verified Partner
                            </span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500">{{ $store->base_url }}</div>
                    @if ($store->partner_contact_email)
                        <div class="text-xs text-slate-600 font-medium">{{ $store->partner_contact_email }}</div>
                    @endif
                </div>
            </header>

            {{-- Billing Summary KPIs --}}
            <section class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Billing Window</div>
                    <div class="mt-1 text-base font-bold text-slate-900">{{ strtoupper($statement->range) }}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        {{ $statement->periodStart ? $statement->periodStart->format('M j, Y') . ' – ' . $statement->periodEnd->format('M j, Y') : 'All-Time Ledger' }}
                    </div>
                </div>

                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Valid Billable Clicks</div>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-800 tabular-nums">{{ number_format($statement->validBillableClicks) }}</div>
                    <div class="text-[11px] text-emerald-700 mt-0.5">Bot &amp; 10m dupes excluded</div>
                </div>

                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-amber-800">Filtered Non-Billable</div>
                    <div class="mt-1 text-2xl font-extrabold text-amber-900 tabular-nums">{{ number_format($statement->filteredClicks) }}</div>
                    <div class="text-[11px] text-amber-800 mt-0.5">Credited at Rs. 0.00</div>
                </div>

                <div class="rounded-2xl bg-indigo-50 border border-indigo-200 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-indigo-700">Total Amount Due</div>
                    <div class="mt-1 text-2xl font-extrabold text-indigo-900 tabular-nums">Rs. {{ number_format($statement->estimatedTotalPkr, 2) }}</div>
                    <div class="text-[11px] text-indigo-700 mt-0.5">Rate: Rs. {{ number_format($statement->cpcRatePkr, 2) }} / valid click</div>
                </div>
            </section>

            {{-- Line Items --}}
            <section class="space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600">Top Referred SKUs</h2>

                @if ($statement->topSkus === [])
                    <div class="rounded-2xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                        No billable referral clicks recorded for {{ $store->name }} in the selected window.
                    </div>
                @else
                    <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">SKU / Listing</th>
                                    <th class="px-4 py-3 text-right">Billable Clicks</th>
                                    <th class="px-4 py-3 text-right">Filtered</th>
                                    <th class="px-4 py-3 text-right">Line Subtotal (PKR)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($statement->topSkus as $sku)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-slate-900">{{ $sku['title'] }}</div>
                                            <div class="text-[11px] text-slate-400 truncate max-w-md">{{ $sku['product_url'] }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums">
                                            {{ number_format($sku['billable_clicks']) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-amber-700 tabular-nums">
                                            {{ number_format($sku['filtered_clicks']) }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-slate-900 tabular-nums">
                                            Rs. {{ number_format($sku['line_total_pkr'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <footer class="border-t border-slate-200 pt-5 text-[11px] text-slate-500 flex flex-col sm:flex-row justify-between gap-2">
                <span>All automated bot/crawler traffic and 10-minute repeat clicks are excluded prior to CPC calculation via PriceScout BotClickFilter.</span>
                <span class="font-semibold text-slate-700">PriceScout Operations</span>
            </footer>
        </article>
    </div>
</body>
</html>
