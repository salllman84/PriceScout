<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <p class="text-xs text-slate-500">
                Billable 30d clicks multiplied by configured partner CPC rates ({{ $data['verified_partners_count'] }} verified partners)
            </p>
        </div>
        <a href="{{ route('admin.analytics.index', ['period' => '30d']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Statements &amp; Export →
        </a>
    </div>

    <div class="grid grid-cols-3 gap-3 text-xs">
        <div class="rounded-xl bg-emerald-50 border border-emerald-200/80 p-3">
            <div class="text-emerald-800">30d Est. Revenue</div>
            <div class="mt-0.5 text-lg font-bold text-emerald-900 tabular-nums">
                Rs. {{ number_format($data['total_estimated_pkr'], 0) }}
            </div>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">Billable Clicks (30d)</div>
            <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($data['total_billable_30d']) }}</div>
        </div>
        <div class="rounded-xl bg-indigo-50/70 border border-indigo-200/70 p-3">
            <div class="text-indigo-800">CPC Rate Cards</div>
            <div class="mt-0.5 text-lg font-bold text-indigo-700 tabular-nums">{{ number_format($data['monetized_stores_count']) }}</div>
        </div>
    </div>

    @if ($data['top_stores'] === [])
        <p class="text-xs text-slate-500 rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-2.5">
            No billable referral clicks or CPC rates recorded yet. Configure store CPC rates under Stores &amp; Scrapers.
        </p>
    @else
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
            @foreach ($data['top_stores'] as $row)
                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="font-semibold text-slate-800 truncate">{{ $row['store']->name }}</span>
                        <span class="text-slate-400 tabular-nums shrink-0">
                            {{ number_format($row['clicks']) }} × Rs. {{ number_format($row['cpc_rate_pkr'], 2) }}
                        </span>
                    </div>
                    <span class="font-bold text-emerald-700 tabular-nums shrink-0">
                        Rs. {{ number_format($row['estimated_pkr'], 2) }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</section>
