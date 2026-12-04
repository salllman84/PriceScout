@extends('layouts.admin')

@section('title', 'System & Webhooks')
@section('heading', 'DevOps Control Plane & Outbound Webhooks')

@section('content')
{{-- Runtime Telemetry Snapshot --}}
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Application Runtime</div>
        <div class="mt-1 text-xl font-bold text-slate-900">PHP {{ $diagnostics['php_version'] }}</div>
        <div class="mt-1 text-xs text-slate-500">
            Laravel {{ $diagnostics['laravel_version'] }} · Env <code class="px-1 bg-slate-100 rounded">{{ $diagnostics['app_env'] }}</code>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Database &amp; TLS</div>
        <div class="mt-1 text-xl font-bold text-slate-900 uppercase">
            {{ $diagnostics['db_driver'] }}
            <span class="text-xs font-semibold {{ $diagnostics['db_tls_enabled'] ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $diagnostics['db_tls_enabled'] ? '· TLS Encrypted' : '· Standard Socket' }}
            </span>
        </div>
        <div class="mt-1 text-xs text-slate-500">
            Cache: <strong>{{ $diagnostics['cache_driver'] }}</strong> · Session: <strong>{{ $diagnostics['session_driver'] }}</strong>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">OPcache &amp; Deploy SHA</div>
        <div class="mt-1 text-xl font-bold {{ $diagnostics['opcache_enabled'] ? 'text-emerald-700' : 'text-slate-700' }}">
            {{ $diagnostics['opcache_enabled'] ? 'OPcache Enabled' : 'OPcache Disabled' }}
        </div>
        <div class="mt-1 text-xs text-slate-500">
            @if ($diagnostics['opcache_used_mb'] !== null)
                Used {{ $diagnostics['opcache_used_mb'] }} MB ·
            @endif
            Git SHA <code class="font-mono bg-slate-100 px-1 rounded">{{ $diagnostics['git_sha'] }}</code>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Total Tracked Rows</div>
        <div class="mt-1 text-2xl font-bold text-indigo-900 tabular-nums">{{ number_format($diagnostics['total_tracked_rows']) }}</div>
        <div class="mt-1 text-xs text-indigo-700">Across 8 core operational &amp; catalog tables</div>
    </div>
</section>

{{-- Core Table Row Counts --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
    <h2 class="text-base font-bold text-slate-900">Database Table Telemetry</h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        @foreach ($diagnostics['table_counts'] as $table => $count)
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 flex items-center justify-between gap-2">
                <span class="font-mono text-slate-700 truncate">{{ $table }}</span>
                <span class="font-bold text-slate-900 tabular-nums">{{ number_format($count) }}</span>
            </div>
        @endforeach
    </div>
</section>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
    {{-- Granular Cache Control --}}
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4 min-w-0">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-base font-bold text-slate-900">Granular Cache Scopes</h2>
                <p class="text-xs text-slate-500">Inspect live cache warmth and selectively invalidate individual subsystem scopes.</p>
            </div>
            <form method="POST" action="{{ route('admin.system.cache') }}" class="shrink-0">
                @csrf
                <input type="hidden" name="scope" value="all">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer">
                    Flush All Scopes
                </button>
            </form>
        </div>

        <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden">
            @foreach ($diagnostics['cache_scopes'] as $scopeKey => $scopeMeta)
                <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs sm:text-sm font-bold text-slate-900">{{ $scopeMeta['label'] }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap {{ $scopeMeta['warm'] ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $scopeMeta['warm'] ? 'Warm' : 'Cold' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $scopeMeta['description'] }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.system.cache') }}" class="shrink-0">
                        @csrf
                        <input type="hidden" name="scope" value="{{ $scopeKey }}">
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap cursor-pointer">
                            Flush
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Batched Telemetry Pruner --}}
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4 min-w-0">
        <div>
            <h2 class="text-base font-bold text-slate-900">Telemetry Data Retention &amp; Pruner</h2>
            <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                Safely removes old raw <code class="bg-slate-100 px-1 rounded">search_logs</code>, <code class="bg-slate-100 px-1 rounded">comparison_logs</code>,
                non-billable bot <code class="bg-slate-100 px-1 rounded">outbound_click_events</code>, and closed <code class="bg-slate-100 px-1 rounded">price_reports</code> in batched 1,000-row chunks.
                Immutable <strong class="text-slate-700">audit_logs</strong> and billable clicks are never touched.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.system.prune') }}" class="space-y-3">
            @csrf
            <div>
                <label for="prune-days" class="block text-xs font-semibold text-slate-700 mb-1">Delete telemetry older than (days)</label>
                <input
                    id="prune-days"
                    type="number"
                    name="days"
                    value="90"
                    min="1"
                    max="3650"
                    required
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>
            <button
                type="submit"
                onclick="return confirm('Prune aged raw telemetry in batches? Immutable audit_logs and billable clicks will remain intact.');"
                class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold transition cursor-pointer"
            >
                Prune Telemetry
            </button>
        </form>
    </section>
</div>

{{-- Outbound Webhook Event Bus --}}
<section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-5 min-w-0">
    <div>
        <h2 class="text-base font-bold text-slate-900">Outbound Webhook Event Bus</h2>
        <p class="text-xs text-slate-500">Fault-isolated 5-second HTTP push notifications across Slack, Discord, Telegram &amp; HMAC-signed JSON endpoints.</p>
    </div>

    <form method="POST" action="{{ route('admin.system.webhooks.store') }}" class="space-y-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
            <div class="min-w-0">
                <label for="wh-name" class="block text-xs font-semibold text-slate-700 mb-1 whitespace-nowrap">Endpoint Name</label>
                <input id="wh-name" type="text" name="name" required placeholder="e.g. Engineering Discord" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-900">
            </div>
            <div class="min-w-0">
                <label for="wh-provider" class="block text-xs font-semibold text-slate-700 mb-1 whitespace-nowrap">Provider Formatter</label>
                <select id="wh-provider" name="provider" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-900">
                    @foreach ($providers as $pKey => $pLabel)
                        <option value="{{ $pKey }}">{{ $pLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="wh-url" class="block text-xs font-semibold text-slate-700 mb-1 whitespace-nowrap">Webhook Target URL</label>
                <input id="wh-url" type="url" name="url" required placeholder="https://discord.com/api/webhooks/..." class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-900">
            </div>
            <div class="min-w-0">
                <label for="wh-secret" class="block text-xs font-semibold text-slate-700 mb-1 whitespace-nowrap">HMAC Secret (opt)</label>
                <input id="wh-secret" type="text" name="secret" placeholder="Optional" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-900">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-5 gap-y-2.5 pt-1">
            @foreach ($supportedEvents as $eKey => $eLabel)
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer whitespace-nowrap">
                    <input type="checkbox" name="events[]" value="{{ $eKey }}" checked class="rounded border-slate-300 text-indigo-600">
                    <span>{{ $eLabel }}</span>
                </label>
            @endforeach
        </div>

        <div class="flex justify-end pt-2 border-t border-slate-200/80">
            <button type="submit" class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer">
                Add Webhook
            </button>
        </div>
    </form>

    @if ($webhooks->isEmpty())
        <p class="text-sm text-slate-500 py-4 text-center">No outbound webhook endpoints registered yet.</p>
    @else
        <div class="divide-y divide-slate-100">
            @foreach ($webhooks as $webhook)
                <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-xs">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-slate-900">{{ $webhook->name }}</span>
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">
                                {{ $providers[$webhook->provider] ?? $webhook->provider }}
                            </span>
                            <span class="px-2 py-0.5 rounded font-semibold {{ $webhook->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $webhook->is_active ? 'Active' : 'Paused' }}
                            </span>
                            @if ($webhook->secret)
                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-semibold">HMAC Signed</span>
                            @endif
                        </div>
                        <div class="font-mono text-[11px] text-slate-500 truncate">{{ $webhook->url }}</div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach (($webhook->events ?? []) as $evt)
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px]">{{ $evt }}</span>
                            @endforeach
                        </div>
                        @if ($webhook->last_triggered_at)
                            <div class="text-[11px] {{ $webhook->last_error ? 'text-rose-700 font-medium' : 'text-slate-500' }}">
                                Last ping {{ $webhook->last_triggered_at->diffForHumans() }} · HTTP {{ $webhook->last_status_code ?? 0 }}
                                @if ($webhook->last_error)
                                    — {{ $webhook->last_error }}
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.system.webhooks.ping', $webhook) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                Send Test Ping
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.system.webhooks.toggle', $webhook) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                {{ $webhook->is_active ? 'Pause' : 'Enable' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.system.webhooks.destroy', $webhook) }}" onsubmit="return confirm('Delete this webhook endpoint?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 font-semibold hover:bg-rose-50 cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
