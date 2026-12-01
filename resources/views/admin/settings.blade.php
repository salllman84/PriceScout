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
@endsection
