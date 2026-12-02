@extends('layouts.app')

@section('title', ($guide->meta_title ?: $guide->title) . ' | PriceScout Guides')
@section('meta_description', $guide->meta_description ?: $guide->excerpt)
@section('canonical_url', route('guides.show', $guide->slug))
@section('og_type', 'article')

@push('head')
<script type="application/ld+json">{!! json_encode($articleJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<article class="max-w-4xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-6 flex-1">
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('guides.index') }}" class="hover:text-indigo-600 transition">Buying Guides</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-slate-900 truncate">{{ $guide->title }}</span>
    </nav>

    <header class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 sm:p-8 space-y-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($guide->departmentLabel())
                <span class="px-2.5 py-0.5 rounded-md font-semibold bg-indigo-50 text-indigo-700">
                    {{ $guide->departmentLabel() }}
                </span>
            @endif
            <span class="text-slate-500">
                Published {{ ($guide->published_at ?? $guide->created_at)?->format('M j, Y') }}
                @if ($guide->author)
                    · by {{ $guide->author->name }}
                @endif
            </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
            {{ $guide->title }}
        </h1>

        <p class="text-sm sm:text-base text-slate-600">
            {{ $guide->excerpt }}
        </p>
    </header>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 sm:p-10">
        {!! $renderedHtml !!}
    </div>
</article>
@endsection
