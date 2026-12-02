<section aria-label="{{ $widget->title() }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-slate-900">{{ $widget->title() }}</h2>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $data['opcache_enabled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                {{ $data['opcache_enabled'] ? 'OPcache ON' : 'OPcache OFF' }}
            </span>
        </div>
        <a href="{{ route('admin.system.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            DevOps console →
        </a>
    </div>

    <div class="p-5 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">Runtime</div>
            <div class="mt-0.5 font-bold text-slate-900">PHP {{ $data['php_version'] }}</div>
            <div class="text-[11px] text-slate-500">Laravel {{ $data['laravel_version'] }}</div>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">Database &amp; Commit</div>
            <div class="mt-0.5 font-bold text-slate-900 uppercase">
                {{ $data['db_driver'] }}
                @if ($data['db_tls_enabled'])
                    <span class="text-emerald-700">· TLS</span>
                @endif
            </div>
            <div class="text-[11px] font-mono text-slate-500">SHA {{ $data['git_sha'] }}</div>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
            <div class="text-slate-500">Total Tracked Rows</div>
            <div class="mt-0.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($data['total_tracked_rows']) }}</div>
            <div class="text-[11px] text-slate-500">Across 8 core tables</div>
        </div>

        <div class="rounded-xl {{ $data['failing_webhooks'] > 0 ? 'bg-rose-50 border-rose-200' : 'bg-emerald-50/70 border-emerald-200' }} border p-3">
            <div class="text-slate-600">Outbound Webhooks</div>
            <div class="mt-0.5 text-lg font-bold {{ $data['failing_webhooks'] > 0 ? 'text-rose-800' : 'text-emerald-800' }} tabular-nums">
                {{ number_format($data['active_webhooks']) }} Active
            </div>
            <div class="text-[11px] {{ $data['failing_webhooks'] > 0 ? 'text-rose-700 font-semibold' : 'text-emerald-700' }}">
                {{ $data['failing_webhooks'] > 0 ? "{$data['failing_webhooks']} delivery error(s)" : 'All channels healthy' }}
            </div>
        </div>
    </div>
</section>
