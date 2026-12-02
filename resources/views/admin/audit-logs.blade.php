@extends('layouts.admin')

@section('title', 'Audit Log')
@section('heading', 'Immutable Audit Trail')

@section('content')
<form method="GET" action="{{ route('admin.audit.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
    <div>
        <label for="audit-action" class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
        <select
            id="audit-action"
            name="action"
            class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
        >
            <option value="">All Actions</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected($activeAction === $act)>{{ $act }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="audit-actor" class="block text-xs font-semibold text-slate-600 mb-1">Actor Email</label>
        <input
            id="audit-actor"
            type="search"
            name="actor_email"
            value="{{ $actorEmail }}"
            placeholder="e.g. founder@pricescout.pk"
            class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
        >
    </div>

    <div class="flex items-center gap-2">
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
            Filter Logs
        </button>
        @if ($activeAction !== '' || $actorEmail !== '')
            <a href="{{ route('admin.audit.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                Reset
            </a>
        @endif
    </div>
</form>

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    @if ($logs->total() > 0)
        <div class="divide-y divide-slate-100">
            @foreach ($logs as $log)
                <article class="p-4 sm:p-5 space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                {{ $log->action }}
                            </span>
                            <span class="text-sm font-semibold text-slate-900">{{ $log->actor_email }}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">{{ $log->actor_role }}</span>
                            @if ($log->auditable_type)
                                <span class="text-xs text-slate-500">
                                    {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                                </span>
                            @endif
                        </div>

                        <div class="text-xs text-slate-400 shrink-0" title="{{ $log->created_at?->toIso8601String() }}">
                            {{ $log->created_at?->diffForHumans() }}
                            @if ($log->ip_address)
                                · {{ $log->ip_address }}
                            @endif
                        </div>
                    </div>

                    @if ($log->before_values !== null || $log->after_values !== null)
                        <details class="rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-xs">
                            <summary class="cursor-pointer font-semibold text-slate-700 select-none">
                                Before / After JSON Diff
                            </summary>
                            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Before</div>
                                    <pre class="p-2.5 rounded-lg bg-white border border-slate-200 overflow-x-auto text-[11px] text-slate-700">{{ json_encode($log->before_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">After</div>
                                    <pre class="p-2.5 rounded-lg bg-white border border-slate-200 overflow-x-auto text-[11px] text-slate-800">{{ json_encode($log->after_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                            </div>
                        </details>
                    @endif
                </article>
            @endforeach
        </div>
    @else
        <div class="p-8 text-center text-sm text-slate-500">
            No audit events recorded yet.
        </div>
    @endif
</section>

@if ($logs->hasPages())
    <div>{{ $logs->links() }}</div>
@endif
@endsection
