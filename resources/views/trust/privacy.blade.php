@extends('layouts.app')

@section('title', 'Privacy Policy | PriceScout')
@section('meta_description', 'How PriceScout protects shopper privacy: zero shopper accounts, salted SHA-256 click fraud filtering without raw IPs, and strict order contact handling.')
@section('canonical_url', route('trust.privacy'))

@section('content')
<div class="max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6 flex-1">
    <header class="space-y-2">
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-semibold">
            Privacy First
        </span>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">Privacy Policy</h1>
        <p class="text-xs sm:text-sm text-slate-500">Zero shopper logins. Minimal technical telemetry. Transparent order privacy.</p>
    </header>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6 text-xs sm:text-sm text-slate-700 leading-relaxed">
        <section class="space-y-1.5">
            <h2 class="text-base font-bold text-slate-900">1. Zero Public Shopper Accounts</h2>
            <p>
                PriceScout intentionally operates without public buyer profiles, passwords, or tracking walls. Your product compare tray (<code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">pricescout_compare_tray</code>) and wholesale cable bag (<code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">pricescout_wholesale_bag</code>) are stored strictly in your browser's own <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">localStorage</code> until checkout.
            </p>
        </section>

        <section class="space-y-1.5">
            <h2 class="text-base font-bold text-slate-900">2. Outbound Clicks &amp; Salted Hashing</h2>
            <p>
                When you click <strong>Visit Store / Buy</strong>, our referral redirect filters automated bots and duplicate clicks using a one-way salted <strong>SHA-256 hash (<code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">ip_hash</code>)</strong>. PriceScout does <strong>not</strong> store raw public IP addresses in click telemetry logs.
            </p>
        </section>

        <section class="space-y-1.5">
            <h2 class="text-base font-bold text-slate-900">3. Zero-Account Price Drop Alerts</h2>
            <p>
                If you optionally submit your email address for a product target-price alert, we store only your alert threshold and a signed unsubscribe token. Every alert notification includes a 1-click instant unsubscribe link that removes your subscription cleanly.
            </p>
        </section>

        <section class="space-y-1.5">
            <h2 class="text-base font-bold text-slate-900">4. PriceScout Direct Wholesale &amp; Retail Orders</h2>
            <p>
                Recipient details entered on <a href="{{ route('wholesale.index') }}" class="text-indigo-600 font-semibold hover:underline">/wholesale</a> or <a href="{{ route('wholesale.bag') }}" class="text-indigo-600 font-semibold hover:underline">/wholesale/bag</a> (name, shop name, WhatsApp number, and shipping address) are used solely for courier booking, invoice generation, WhatsApp confirmation, and passwordless order tracking via <a href="{{ route('order.track') }}" class="text-indigo-600 font-semibold hover:underline">/track-order</a>. We never sell or share buyer phone numbers with third parties.
            </p>
        </section>
    </div>
</div>
@endsection
