@props(['category', 'class' => 'w-5 h-5'])

@switch($category)
    @case('cpus')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="7" y="7" width="10" height="10" rx="1.5" />
            <path stroke-linecap="round" d="M9.5 3.5V7m5-3.5V7M9.5 17v3.5m5-3.5v3.5M3.5 9.5H7m-3.5 5H7M17 9.5h3.5M17 14.5h3.5" />
        </svg>
        @break
    @case('gpus')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="3" y="6.5" width="18" height="10" rx="2" />
            <circle cx="9" cy="11.5" r="2.25" />
            <circle cx="15.5" cy="11.5" r="2.25" />
            <path stroke-linecap="round" d="M6 16.5v2.5m5-2.5v2.5" />
        </svg>
        @break
    @case('ram')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="2.5" y="7" width="19" height="8" rx="1.5" />
            <path stroke-linecap="round" d="M6.5 10.5v1.5m3.5-1.5v1.5m4-1.5v1.5m3.5-1.5v1.5M5 15v2m4-2v2m6-2v2m4-2v2" />
        </svg>
        @break
    @case('ssds')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="4" y="4.5" width="16" height="15" rx="2" />
            <path stroke-linecap="round" d="M4 14.5h16M8 17h1m3 0h4" />
        </svg>
        @break
    @case('motherboards')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="3.5" y="3.5" width="17" height="17" rx="2" />
            <rect x="7" y="7" width="5" height="5" rx="0.75" />
            <path stroke-linecap="round" d="M16 7v5m-9 3.5h10M7 18h6" />
        </svg>
        @break
    @case('psus')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12.5 8.5L9.5 12h4l-2 3.5" />
        </svg>
        @break
    @case('cases')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="6" y="2.5" width="12" height="19" rx="2" />
            <path stroke-linecap="round" d="M9.5 6.5h5M12 16.5h.01" />
        </svg>
        @break
    @case('coolers')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <circle cx="12" cy="12" r="8.5" />
            <circle cx="12" cy="12" r="2" />
            <path stroke-linecap="round" d="M12 10V4.5M13.7 13l4.6 2.7M10.3 13l-4.6 2.7" />
        </svg>
        @break
    @case('monitors')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="2.5" y="4" width="19" height="12.5" rx="2" />
            <path stroke-linecap="round" d="M8 20h8M12 16.5V20" />
        </svg>
        @break
    @case('laptops')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="4" y="5" width="16" height="10.5" rx="1.75" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 18.5h19" />
        </svg>
        @break
    @case('mobiles')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="7" y="2.5" width="10" height="19" rx="2.25" />
            <path stroke-linecap="round" d="M11 18.5h2" />
        </svg>
        @break
    @case('tablets')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="4.5" y="2.5" width="15" height="19" rx="2.25" />
            <path stroke-linecap="round" d="M11 18.5h2" />
        </svg>
        @break
    @case('mice')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="6" y="2.75" width="12" height="18.5" rx="6" />
            <path stroke-linecap="round" d="M12 6.75v3.5" />
        </svg>
        @break
    @case('keyboards')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="2.5" y="6" width="19" height="12" rx="2.5" />
            <path stroke-linecap="round" d="M6.5 10h1m3 0h1m3 0h1m3 0h.5M6.5 13h1m3 0h1m3 0h1m-6 2.5h6" />
        </svg>
        @break
    @case('headsets')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 13a8 8 0 0116 0v4.5a2.5 2.5 0 01-2.5 2.5H16v-6h4M4 13v4.5A2.5 2.5 0 006.5 20H8v-6H4" />
        </svg>
        @break
    @case('cables-hubs')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 7.5V3.75m4.5 3.75V3.75M7.5 7.5h9v4.5a4.5 4.5 0 01-9 0V7.5zM12 16.5v4.25" />
        </svg>
        @break
    @case('controllers')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 8.5h11a4 4 0 013.9 4.9l-.8 3.6a2.25 2.25 0 01-3.9 1L14.8 16H9.2l-1.9 2a2.25 2.25 0 01-3.9-1l-.8-3.6A4 4 0 016.5 8.5zM7.5 12h3M9 10.5v3M15.75 11.25h.01M17.25 12.75h.01" />
        </svg>
        @break
    @case('speakers')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="5" y="3" width="14" height="18" rx="2.5" />
            <circle cx="12" cy="8" r="1.5" />
            <circle cx="12" cy="14.5" r="3" />
        </svg>
        @break
    @case('mousepads')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2.5" />
            <path stroke-linecap="round" d="M7 15h4" />
        </svg>
        @break
    @case('microphones')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-12 0v1.5a6 6 0 006 6zm0 0v3m-3.75 0h7.5M12 3a3 3 0 00-3 3v6a3 3 0 106 0V6a3 3 0 00-3-3z" />
        </svg>
        @break
    @case('webcams')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <circle cx="12" cy="10" r="5.5" />
            <circle cx="12" cy="10" r="2" />
            <path stroke-linecap="round" d="M7 20h10M12 15.5V20" />
        </svg>
        @break
    @case('laptop-accessories')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 17h16M6 17l2-9h8l2 9M9 8V5.5A1.5 1.5 0 0110.5 4h3A1.5 1.5 0 0115 5.5V8" />
        </svg>
        @break
    @case('mobile-accessories')
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="6" y="4" width="12" height="16" rx="2" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12.5 8.5l-2.5 4h3.5l-2 3.5" />
        </svg>
        @break
    @default
        <svg xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
        </svg>
@endswitch
