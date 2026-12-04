@extends('layouts.admin')

@section('title', 'Catalog Rules')
@section('heading', 'Brand Alias Dictionary & Spam Quarantine Guardrails')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Brand Alias Dictionary --}}
    <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4 min-w-0">
        <div>
            <h2 class="text-base font-bold text-slate-900">Dynamic Brand Aliases</h2>
            <p class="text-xs text-slate-500">Normalize sub-brands (e.g. <code class="bg-slate-100 px-1 rounded">redmi</code> → <code class="bg-slate-100 px-1 rounded">Xiaomi</code>) transparently inside catalog matching.</p>
        </div>

        <form method="POST" action="{{ route('admin.catalog-rules.aliases.store') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-2 items-center">
            @csrf
            <div>
                <label class="sr-only" for="alias-input">Alias</label>
                <input id="alias-input" type="text" name="alias" required placeholder="Alias (e.g. poco)" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-900">
            </div>
            <div>
                <label class="sr-only" for="canonical-brand-input">Canonical Brand</label>
                <input id="canonical-brand-input" type="text" name="canonical_brand" required placeholder="Canonical (Xiaomi)" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-900">
            </div>
            <button type="submit" class="h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer">
                Save Alias
            </button>
        </form>

        <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden">
            @forelse ($aliases as $alias)
                <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <span class="font-mono font-semibold text-slate-900">{{ $alias->alias }}</span>
                        <span class="text-slate-400 mx-1">→</span>
                        <span class="font-bold text-indigo-700">{{ $alias->canonical_brand }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="{{ route('admin.catalog-rules.aliases.toggle', $alias) }}">
                            @csrf
                            <button type="submit" class="px-2 py-1 rounded-md text-[11px] font-semibold cursor-pointer {{ $alias->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $alias->is_active ? 'Active' : 'Paused' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.catalog-rules.aliases.destroy', $alias) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2 py-1 rounded-md text-[11px] font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-4 text-center text-xs text-slate-500">No brand aliases configured yet.</div>
            @endforelse
        </div>
    </section>

    {{-- Spam & Mis-Scraped Accessory Quarantine Rules --}}
    <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4 min-w-0">
        <div>
            <h2 class="text-base font-bold text-slate-900">Scraper Spam &amp; Accessory Quarantine Rules</h2>
            <p class="text-xs text-slate-500">Automatically skips mis-scraped covers, protectors, or junk prices inside <code class="bg-slate-100 px-1 rounded">ScrapeOrchestrator</code> and counts them under <code class="bg-slate-100 px-1 rounded">items_skipped</code>.</p>
        </div>

        <form method="POST" action="{{ route('admin.catalog-rules.quarantine.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
            @csrf
            <div class="min-w-0">
                <label class="block text-xs font-medium text-slate-700 mb-1 whitespace-nowrap" for="q-dept">Department</label>
                <select id="q-dept" name="department_slug" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white">
                    <option value="">All Departments</option>
                    @foreach ($departments as $slug => $meta)
                        <option value="{{ $slug }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label class="block text-xs font-medium text-slate-700 mb-1 whitespace-nowrap" for="q-cat">Category (opt)</label>
                <select id="q-cat" name="category_slug" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white">
                    <option value="">All Categories</option>
                    @foreach ($categories as $slug => $meta)
                        <option value="{{ $slug }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label class="block text-xs font-medium text-slate-700 mb-1 whitespace-nowrap" for="q-type">Rule Type</label>
                <select id="q-type" name="rule_type" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white">
                    @foreach ($ruleTypes as $rKey => $rLabel)
                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label class="block text-xs font-medium text-slate-700 mb-1 whitespace-nowrap" for="q-val">Value (PKR / Keyword)</label>
                <input id="q-val" type="text" name="rule_value" required placeholder="8000 or back cover" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white">
            </div>
            <div class="sm:col-span-2 flex justify-end pt-1">
                <button type="submit" class="h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold whitespace-nowrap shrink-0 cursor-pointer">
                    Add Quarantine Rule
                </button>
            </div>
        </form>

        <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden">
            @forelse ($rules as $rule)
                <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded font-semibold {{ $rule->rule_type === 'min_price_pkr' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $rule->rule_type === 'min_price_pkr' ? 'Min Price' : 'Blocked Keyword' }}
                            </span>
                            <span class="font-bold text-slate-900">
                                {{ $rule->rule_type === 'min_price_pkr' ? 'Rs. '.number_format((float) $rule->rule_value) : '"'.$rule->rule_value.'"' }}
                            </span>
                            <span class="text-slate-400">in</span>
                            <span class="font-semibold text-slate-700">
                                {{ $rule->department_slug ? ($departments[$rule->department_slug]['label'] ?? $rule->department_slug) : 'Global' }}
                                @if ($rule->category_slug)
                                    / {{ $rule->category_slug }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="{{ route('admin.catalog-rules.quarantine.toggle', $rule) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-md text-[11px] font-semibold cursor-pointer {{ $rule->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $rule->is_active ? 'Active' : 'Disabled' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.catalog-rules.quarantine.destroy', $rule) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-md text-[11px] font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-4 text-center text-xs text-slate-500">No quarantine rules defined yet.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
