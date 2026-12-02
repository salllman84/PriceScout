<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold tabular-nums {{ $data['open_count'] > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                {{ number_format($data['open_count']) }} open
            </span>
        </div>
        <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Manage queue →
        </a>
    </div>

    @if ($data['reports']->isNotEmpty())
        <div class="divide-y divide-slate-100">
            @foreach ($data['reports'] as $report)
                <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-100 text-rose-800">
                                {{ $report->issueLabel() }}
                            </span>
                            <span class="text-sm font-semibold text-slate-900 truncate">
                                {{ $report->product?->displayTitle() ?? 'Product #'.$report->product_id }}
                            </span>
                            @if ($report->listing?->store)
                                <span class="text-xs text-slate-500">({{ $report->listing->store->name }})</span>
                            @endif
                        </div>
                        @if ($report->details)
                            <p class="mt-1 text-xs text-slate-600">{{ $report->details }}</p>
                        @endif
                    </div>
                    <span class="text-xs text-slate-400 shrink-0">{{ $report->created_at?->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-6 text-center text-sm text-slate-500">
            No open price reports right now.
        </div>
    @endif
</section>
