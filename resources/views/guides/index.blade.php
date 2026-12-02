@extends('layouts.app')

@section('title', 'Tech Buying Guides & Live PKR Price Picks | PriceScout')
@section('meta_description', 'Editorial hardware, laptop, and mobile buying guides in Pakistan featuring live auto-updating PKR store prices.')
@section('canonical_url', route('guides.index'))

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-6 flex-1">
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900">Buying Guides</span>
    </nav>

    <header class="space-y-2">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
            PriceScout Tech Buying Guides
        </h1>
        <p class="text-sm text-slate-600 max-w-2xl">
            Curated PC component, laptop, smartphone, and accessory buying recommendations with live PKR prices updated automatically from all 12 stores.
        </p>
    </header>

    <div class="flex items-center gap-2 overflow-x-auto pb-2" aria-label="Filter guides by department">
        <a
            href="{{ route('guides.index') }}"
            class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition shrink-0 {{ $activeDepartment === null ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300' }}"
        >
            All Guides
        </a>
        @foreach ($departments as $slug => $meta)
            <a
                href="{{ route('guides.index', ['department' => $slug]) }}"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-medium border transition shrink-0 {{ $activeDepartment === $slug ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300' }}"
            >
                {{ $meta['label'] }}
            </a>
        @endforeach
    </div>

    @if ($guides->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center text-sm text-slate-500">
            No published buying guides in this department yet.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($guides as $guide)
                <article class="bg-white rounded-2xl border border-slate-200 hover:border-indigo-300 shadow-xs p-5 flex flex-col justify-between gap-4 transition">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            @if ($guide->departmentLabel())
                                <span class="px-2.5 py-0.5 rounded-md font-semibold bg-indigo-50 text-indigo-700">
                                    {{ $guide->departmentLabel() }}
                                </span>
                            @endif
                            <span class="text-slate-400">
                                {{ ($guide->published_at ?? $guide->created_at)?->format('M j, Y') }}
                            </span>
                        </div>

                        <h2 class="text-lg font-bold text-slate-900 leading-snug">
                            <a href="{{ route('guides.show', $guide->slug) }}" class="hover:text-indigo-700 transition">
                                {{ $guide->title }}
                            </a>
                        </h2>

                        <p class="text-xs sm:text-sm text-slate-600 line-clamp-3">
                            {{ $guide->excerpt }}
                        </p>
                    </div>

                    <a href="{{ route('guides.show', $guide->slug) }}" class="text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                        Read Guide &amp; Live Prices →
                    </a>
                </article>
            @endforeach
        </div>

        @if ($guides->hasPages())
            <div class="pt-4">{{ $guides->links() }}</div>
        @endif
    @endif
</div>
@endsection
