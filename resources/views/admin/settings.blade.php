@extends('layouts.admin')

@section('title', 'Marketing & Site Settings')
@section('heading', 'Marketing, Analytics & Monetization Settings')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-6">
        @csrf

        {{-- Top Announcement Banner --}}
        <div class="space-y-3 pb-5 border-b border-slate-100">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Top Announcement Banner</h2>
                    <p class="text-xs text-slate-500">Shown cleanly above the sticky header on all public pages.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                    <input
                        type="checkbox"
                        name="announcement_enabled"
                        value="1"
                        @checked(old('announcement_enabled', $settings['announcement_enabled']))
                        class="w-4 h-4 rounded border-slate-300 text-indigo-600"
                    >
                    <span>Enable Banner</span>
                </label>
            </div>

            <div>
                <label for="announcement_text" class="block text-xs font-semibold text-slate-700 mb-1">Banner Message</label>
                <input
                    id="announcement_text"
                    type="text"
                    name="announcement_text"
                    value="{{ old('announcement_text', $settings['announcement_text']) }}"
                    placeholder="e.g. Check out today's biggest GPU & mobile price drops!"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="announcement_url" class="block text-xs font-semibold text-slate-700 mb-1">Link URL (optional)</label>
                <input
                    id="announcement_url"
                    type="text"
                    name="announcement_url"
                    value="{{ old('announcement_url', $settings['announcement_url']) }}"
                    placeholder="/deals or https://..."
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>
        </div>

        {{-- Google Analytics & Search Console --}}
        <div class="space-y-3 pb-5 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Google Analytics 4 &amp; Search Console</h2>
                <p class="text-xs text-slate-500">Injected automatically into public &lt;head&gt; (never rendered on /admin).</p>
            </div>

            <div>
                <label for="ga4_measurement_id" class="block text-xs font-semibold text-slate-700 mb-1">GA4 Measurement ID</label>
                <input
                    id="ga4_measurement_id"
                    type="text"
                    name="ga4_measurement_id"
                    value="{{ old('ga4_measurement_id', $settings['ga4_measurement_id']) }}"
                    placeholder="G-XXXXXXXXXX"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="search_console_meta" class="block text-xs font-semibold text-slate-700 mb-1">Google Search Console Verification Code</label>
                <input
                    id="search_console_meta"
                    type="text"
                    name="search_console_meta"
                    value="{{ old('search_console_meta', $settings['search_console_meta']) }}"
                    placeholder="Paste verification code or full <meta name=&quot;google-site-verification&quot; ...>"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>
        </div>

        {{-- Google AdSense --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Google AdSense Slots</h2>
                    <p class="text-xs text-slate-500">Controls <code class="px-1 bg-slate-100 rounded">&lt;x-ad-slot&gt;</code> placements across storefront views.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                    <input
                        type="checkbox"
                        name="adsense_enabled"
                        value="1"
                        @checked(old('adsense_enabled', $settings['adsense_enabled']))
                        class="w-4 h-4 rounded border-slate-300 text-indigo-600"
                    >
                    <span>Enable AdSense</span>
                </label>
            </div>

            <div>
                <label for="adsense_client_id" class="block text-xs font-semibold text-slate-700 mb-1">AdSense Publisher Client ID</label>
                <input
                    id="adsense_client_id"
                    type="text"
                    name="adsense_client_id"
                    value="{{ old('adsense_client_id', $settings['adsense_client_id']) }}"
                    placeholder="ca-pub-xxxxxxxxxxxxxxxx"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>
        </div>

        {{-- First-Party Commerce WhatsApp & Bank Instructions --}}
        <div class="space-y-3 pt-5 border-t border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Direct Commerce &amp; Wholesale Handoff</h2>
                <p class="text-xs text-slate-500">Shown on <code class="px-1 bg-slate-100 rounded">/wholesale/*</code> checkout, WhatsApp quick order buttons, and order confirmation pages.</p>
            </div>

            <div>
                <label for="commerce_whatsapp_number" class="block text-xs font-semibold text-slate-700 mb-1">Sales WhatsApp Number</label>
                <input
                    id="commerce_whatsapp_number"
                    type="text"
                    name="commerce_whatsapp_number"
                    value="{{ old('commerce_whatsapp_number', $settings['commerce_whatsapp_number']) }}"
                    placeholder="+92 300 1234567"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="commerce_bank_details" class="block text-xs font-semibold text-slate-700 mb-1">Bank Transfer / IBAN Instructions</label>
                <textarea
                    id="commerce_bank_details"
                    name="commerce_bank_details"
                    rows="3"
                    placeholder="Meezan Bank · Account Title: PriceScout Direct · IBAN: PK00MEZN..."
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >{{ old('commerce_bank_details', $settings['commerce_bank_details']) }}</textarea>
            </div>
        </div>

        <button
            type="submit"
            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer"
        >
            Save Settings
        </button>
    </form>

    {{-- Cache Controls --}}
    <section class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Cache Management</h2>
            <p class="mt-1 text-xs text-slate-500">
                Flush cached homepage showcase cards, header department menus, and site settings immediately.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.cache.clear') }}">
            @csrf
            <button
                type="submit"
                class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer"
            >
                Clear Navigation &amp; Site Cache
            </button>
        </form>
    </section>
</div>

{{-- Multi-Currency FX Rates Manager --}}
@if (isset($currencyRates))
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Currency &amp; FX Rates Manager</h2>
                <p class="text-xs text-slate-500">
                    Controls PKR normalization multipliers (<code class="bg-slate-100 px-1 rounded">rate × (1 + spread%)</code>) cached for 30m across all scrapers.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.settings.currency.sync') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
                    Sync Live FX Rates
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($currencyRates as $fx)
                <form method="POST" action="{{ route('admin.settings.currency.update') }}" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="currency_code" value="{{ $fx->currency_code }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-bold text-sm text-slate-900">1 {{ $fx->currency_code }} → PKR</div>
                        <div class="text-[11px] text-slate-500">
                            Effective: <strong class="text-emerald-700 tabular-nums">Rs. {{ number_format($fx->effectiveRate(), 2) }}</strong>
                            · {{ strtoupper($fx->source) }}
                            @if ($fx->fetched_at)
                                ({{ $fx->fetched_at->diffForHumans() }})
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Base Rate (PKR)</label>
                            <input
                                type="number"
                                step="0.0001"
                                min="0.01"
                                name="rate_to_pkr"
                                value="{{ $fx->rate_to_pkr }}"
                                required
                                class="w-full min-h-[36px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-xs tabular-nums"
                            >
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Buffer Spread (%)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="50"
                                name="spread_percent"
                                value="{{ $fx->spread_percent }}"
                                required
                                class="w-full min-h-[36px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-xs tabular-nums"
                            >
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                            Save {{ $fx->currency_code }} Rate
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>
@endif
@endsection
