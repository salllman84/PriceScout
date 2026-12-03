@extends('layouts.admin')

@section('title', 'Overview')
@section('heading', 'Operations Overview')

@section('content')
<div class="space-y-6">
    @if (count($availableDomains) > 0)
        <nav class="flex flex-wrap items-center gap-2" aria-label="Workspace scope filter">
            <a
                href="{{ route('admin.dashboard', ['scope' => 'all']) }}"
                class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $activeScope === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
            >
                All Workspaces
            </a>
            @foreach ($availableDomains as $domainKey)
                <a
                    href="{{ route('admin.dashboard', ['scope' => $domainKey]) }}"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $activeScope === $domainKey ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
                >
                    {{ $domainMeta[$domainKey]['tab'] ?? ucfirst($domainKey) }}
                </a>
            @endforeach
        </nav>
    @endif

    @foreach ($sections as $section)
        <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-1 border-b border-slate-200 pb-2">
                <h2 class="text-xs font-bold uppercase tracking-wider {{ $section['key'] === 'in_store' ? 'text-indigo-700' : ($section['key'] === 'out_store' ? 'text-slate-700' : 'text-amber-700') }}">
                    {{ $section['label'] }}
                </h2>
                <p class="text-[11px] text-slate-500">{{ $section['subtitle'] }}</p>
            </div>

            <div class="space-y-5">
                @foreach ($section['widgets'] as $widget)
                    @include($widget->view(), ['widget' => $widget, 'data' => $widget->resolveData()])
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection
