@extends('layouts.app')

@section('title', 'Unsubscribed from Price Alert | PriceScout')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="max-w-xl w-full mx-auto px-4 py-12 flex-1">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-8 text-center space-y-4">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 font-bold text-xl">
            ✓
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Unsubscribed from Price Alert</h1>
        <p class="text-sm text-slate-600">
            Your zero-account price drop alert
            @if ($alert->product)
                for <strong>{{ $alert->product->displayTitle() }}</strong>
            @endif
            has been disabled. We will not send any further emails for this target price.
        </p>

        <div class="pt-2 flex flex-wrap justify-center gap-3">
            @if ($alert->product?->slug)
                <a href="{{ route('product.show', $alert->product->slug) }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                    Back to Product Page
                </a>
            @endif
            <a href="{{ route('home') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold">
                Home
            </a>
        </div>
    </div>
</div>
@endsection
