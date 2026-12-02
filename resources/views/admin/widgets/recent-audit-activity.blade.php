<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
        <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
        <a href="{{ route('admin.audit.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            Full audit log →
        </a>
    </div>

    @if ($data['logs']->isNotEmpty())
        <div class="divide-y divide-slate-100">
            @foreach ($data['logs'] as $log)
                <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded font-semibold bg-slate-100 text-slate-800">{{ $log->action }}</span>
                            <span class="font-medium text-slate-900">{{ $log->actor_email }}</span>
                            <span class="text-slate-400">({{ $log->actor_role }})</span>
                        </div>
                        @if ($log->auditable_type)
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                            </div>
                        @endif
                    </div>
                    <span class="text-slate-400 shrink-0">{{ $log->created_at?->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-6 text-center text-sm text-slate-500">
            No audit events recorded yet.
        </div>
    @endif
</section>
