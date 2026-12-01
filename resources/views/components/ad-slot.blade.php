@props([
    'format' => 'auto',
    'slotName' => null,
])

@php
    $adSettings = app(\App\Services\SiteSettingsService::class);
    $adsenseEnabled = $adSettings->adsenseEnabled();
@endphp

@if ($adsenseEnabled)
    @php
        $clientId = $adSettings->adsenseClientId();
        $resolvedSlot = trim((string) ($slotName ?: $attributes->get('slot', 'inline'))) ?: 'inline';
    @endphp

    @once
        @if ($clientId !== '')
            @push('head')
                <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ urlencode($clientId) }}" crossorigin="anonymous"></script>
            @endpush
        @endif
    @endonce

    <aside
        class="my-6 rounded-2xl border border-slate-200/80 bg-white/90 px-4 py-3 text-center"
        data-ad-slot="{{ $resolvedSlot }}"
        aria-label="Advertisement"
    >
        <p class="mb-2 text-[10px] font-medium uppercase tracking-wider text-slate-400">Advertisement</p>
        @if ($clientId !== '')
            <ins
                class="adsbygoogle block"
                style="display:block"
                data-ad-client="{{ $clientId }}"
                data-ad-slot="{{ $resolvedSlot }}"
                data-ad-format="{{ $format }}"
                data-full-width-responsive="true"
            ></ins>
        @else
            <div class="min-h-[64px] flex items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">
                Ad slot ready ({{ $resolvedSlot }})
            </div>
        @endif
    </aside>
@endif
