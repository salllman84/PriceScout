@props([
    'store',
    'size' => 'sm',
    'showCurrency' => false,
    'noTruncate' => false,
    'nameClass' => 'text-sm font-semibold text-slate-900',
])

@php
    $boxClasses = $size === 'md' ? 'w-6 h-6 rounded-md' : 'w-5 h-5 rounded';
    $textClasses = $size === 'md' ? 'text-[10px]' : 'text-[9px]';
    $isArray = is_array($store);
    $storeName = $isArray ? $store['name'] : $store->name;
    $storeCurrency = $isArray ? $store['currency'] : $store->currency;
    $logoUrl = $isArray ? ($store['logo_url'] ?? null) : $store->logoUrl();
    $monogram = $isArray ? $store['monogram'] : $store->monogram();
    $monogramColors = $isArray ? $store['monogram_classes'] : $store->monogramColorClasses();
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 min-w-0']) }}>
    <span class="{{ $boxClasses }} bg-white border border-slate-200/90 p-0.5 inline-flex items-center justify-center overflow-hidden shrink-0">
        @if ($logoUrl)
            <img
                src="{{ $logoUrl }}"
                alt="{{ $storeName }} logo"
                loading="lazy"
                class="w-full h-full object-contain"
                onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
            >
        @endif
        <span class="{{ $logoUrl ? 'hidden' : '' }} w-full h-full rounded-[3px] flex items-center justify-center font-bold {{ $textClasses }} {{ $monogramColors }}" aria-hidden="true">
            {{ $monogram }}
        </span>
    </span>

    <span class="{{ $nameClass }} {{ $noTruncate ? 'whitespace-nowrap' : 'truncate' }}">{{ $storeName }}</span>

    @if ($showCurrency)
        <span class="text-[11px] font-semibold text-slate-400 shrink-0">
            {{ $storeCurrency === 'PKR' ? 'PKR' : $storeCurrency.' → PKR' }}
        </span>
    @endif
</span>
