<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <p class="text-xs text-slate-500">
                Lowest-PKR win rates across {{ number_format($data['multi_store_products']) }} multi-store matched products
            </p>
        </div>
        <a href="{{ route('admin.analytics.index') }}#competitor-matrix" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Full Matrix →
        </a>
    </div>

    @if ($data['top_stores'] === [])
        <p class="text-xs text-slate-500 rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-2.5">
            No multi-store matched products available yet.
        </p>
    @else
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden text-xs">
            @foreach ($data['top_stores'] as $row)
                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="font-semibold text-slate-900 truncate">{{ $row['store']->name }}</span>
                        <span class="text-slate-400 shrink-0 tabular-nums">
                            {{ number_format($row['win_count']) }}/{{ number_format($row['competed_products']) }} lowest
                        </span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 tabular-nums">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">
                            {{ $row['win_rate_pct'] }}% win
                        </span>
                        <span class="text-slate-500">
                            +{{ $row['avg_delta_pct'] }}% avg
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
