<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <p class="text-xs text-slate-500">
                Healthy: <span class="font-semibold text-emerald-700">{{ $data['healthy_stores'] }}/{{ $data['total_stores'] }}</span> stores
                · Failing: <span class="font-semibold {{ $data['failing_stores'] > 0 ? 'text-rose-600' : 'text-slate-600' }}">{{ $data['failing_stores'] }}</span>
                · 30d Fleet SLA: <span class="font-semibold text-indigo-700">{{ $data['uptime_percent'] }}%</span>
            </p>
        </div>
        <a href="{{ route('admin.stores.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            All stores →
        </a>
    </div>

    @if (! empty($data['alerts']))
        <div class="divide-y divide-slate-100">
            @foreach ($data['alerts'] as $alert)
                <div class="py-2.5 first:pt-0 last:pb-0 space-y-1">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-slate-900">{{ $alert['store']->name }}</span>
                        <span class="text-slate-400">{{ $alert['started_at']?->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5 break-words">
                        {{ $alert['error_details'] }}
                    </p>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800">
            All {{ $data['total_stores'] }} active store scrapers are currently healthy.
        </div>
    @endif
</section>
