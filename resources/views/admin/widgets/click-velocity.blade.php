<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <p class="text-xs text-slate-500">
                Today: {{ number_format($data['today_billable']) }} vs Yesterday: {{ number_format($data['yesterday_billable']) }}
                · 7d vs prior 7d:
                <span class="font-semibold {{ $data['trend_percent'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                    {{ $data['trend_percent'] >= 0 ? '+' : '' }}{{ $data['trend_percent'] }}%
                </span>
            </p>
        </div>
        <a href="{{ route('admin.analytics.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Full analytics →
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">7d Billable</div>
            <div class="mt-0.5 text-lg font-bold text-indigo-700 tabular-nums">{{ number_format($data['billable_7d']) }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">30d Billable</div>
            <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($data['billable_30d']) }}</div>
        </div>
        <div class="rounded-xl bg-amber-50/80 border border-amber-200/70 p-3">
            <div class="text-amber-800">Filtered Bots / Dupes (30d)</div>
            <div class="mt-0.5 text-lg font-bold text-amber-900 tabular-nums">{{ number_format($data['filtered_bot_clicks_30d']) }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">All-Time Billable</div>
            <div class="mt-0.5 text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($data['all_time_billable']) }}</div>
        </div>
    </div>

    <div class="space-y-2 pt-1">
        @foreach ($data['daily_rows'] as $row)
            @php
                $widthPct = $data['max_daily_clicks'] > 0 ? round(($row['clicks'] / $data['max_daily_clicks']) * 100) : 0;
            @endphp
            <div class="flex items-center gap-3 text-xs">
                <span class="w-12 text-slate-500 font-medium shrink-0">{{ $row['date'] }}</span>
                <div class="flex-1 h-4 rounded-lg bg-slate-100 overflow-hidden">
                    <div class="h-full bg-indigo-500 rounded-lg" style="width: {{ max(2, $widthPct) }}%"></div>
                </div>
                <span class="w-10 text-right font-semibold text-slate-800 tabular-nums shrink-0">{{ number_format($row['clicks']) }}</span>
            </div>
        @endforeach
    </div>
</section>
