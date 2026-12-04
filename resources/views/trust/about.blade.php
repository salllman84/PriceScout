@extends('layouts.app')

@section('title', 'About PriceScout | Tech Price Comparison & Direct Cables')
@section('meta_description', 'Learn how PriceScout aggregates live consumer tech prices across Pakistani and UK stores alongside our factory-direct wholesale cable division—with zero user accounts.')
@section('canonical_url', route('trust.about'))

@section('content')
<div class="max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8 flex-1">
    <header class="space-y-2">
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-semibold">
            About PriceScout
        </span>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Fast, Unbiased Tech Price Comparison Across {{ number_format(max(1, $activeStoreCount)) }} Online Stores
        </h1>
        <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
            PriceScout gives Pakistani tech buyers and computer builders one clean place to search CPUs, GPUs, laptops, mobile phones, tablets, and accessories side-by-side—sorted lowest to highest in PKR without forced signups or clutter.
        </p>
    </header>

    <section class="grid grid-cols-1 md:grid-cols-2 gap-5 text-sm">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <h2 class="text-base font-bold text-slate-900">100% Login-Free Storefront</h2>
            <p class="text-slate-600 leading-relaxed text-xs sm:text-sm">
                Public shoppers never need an account, username, or password. Search products, compare store prices, embed buying guides, subscribe to 1-click price drop emails, or track direct orders seamlessly without signing up.
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <h2 class="text-base font-bold text-slate-900">Direct Store Checkout &amp; Transparency</h2>
            <p class="text-slate-600 leading-relaxed text-xs sm:text-sm">
                Clicking <strong>Visit Store / Buy</strong> takes you directly to the retailer's own product page to complete your purchase. Foreign listings (such as GBP) are automatically normalized into PKR alongside live multi-currency rates.
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <h2 class="text-base font-bold text-slate-900">PriceScout Direct Cable Supply</h2>
            <p class="text-slate-600 leading-relaxed text-xs sm:text-sm">
                Through <a href="{{ route('wholesale.index') }}" class="text-indigo-600 font-semibold hover:underline">/wholesale</a>, mobile shopkeepers and retail buyers can order PriceScout-manufactured charging &amp; data cables in bulk cartons or hybrid single units directly from our factory stock.
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <h2 class="text-base font-bold text-slate-900">Algorithmic Store Reliability</h2>
            <p class="text-slate-600 leading-relaxed text-xs sm:text-sm">
                Store reliability indicators combine crawl freshness, verified partner onboarding, price dispute resolution speed, and match accuracy rather than arbitrary user-submitted star ratings.
            </p>
        </div>
    </section>

    <section class="bg-slate-900 text-white rounded-3xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold">Own a Pakistani Tech Store?</h2>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Apply for Verified Partner status and access merchant traffic intelligence.</p>
        </div>
        <a href="{{ route('partners.public') }}" class="px-5 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white text-xs sm:text-sm font-bold shrink-0 text-center transition">
            Partner With Us →
        </a>
    </section>
</div>
@endsection
