<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <p class="text-xs text-slate-500">
                Top unmet searches across {{ number_format($data['total_14d']) }} tracked queries in the last 14 days
            </p>
        </div>
        <a href="{{ route('admin.search.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Search Intelligence →
        </a>
    </div>

    <div class="grid grid-cols-3 gap-3 text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">14d Queries</div>
            <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($data['total_14d']) }}</div>
        </div>
        <div class="rounded-xl bg-rose-50/70 border border-rose-200/70 p-3">
            <div class="text-rose-800">Zero-Result Rate</div>
            <div class="mt-0.5 text-lg font-bold text-rose-700 tabular-nums">
                {{ number_format($data['zero_14d']) }}
                <span class="text-xs font-medium text-rose-600">({{ $data['zero_rate_pct'] }}%)</span>
            </div>
        </div>
        <div class="rounded-xl bg-indigo-50/70 border border-indigo-200/70 p-3">
            <div class="text-indigo-800">Active Synonyms</div>
            <div class="mt-0.5 text-lg font-bold text-indigo-700 tabular-nums">{{ number_format($data['active_synonyms']) }}</div>
        </div>
    </div>

    @if ($data['top_missed'] === [])
        <p class="text-xs text-slate-500 rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-2.5">
            No zero-result search queries recorded in the last 14 days.
        </p>
    @else
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
            @foreach ($data['top_missed'] as $row)
                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs">
                    <span class="font-semibold text-slate-800 truncate">“{{ $row['query'] }}”</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-semibold tabular-nums shrink-0">
                        {{ number_format($row['count']) }}x
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</section>
