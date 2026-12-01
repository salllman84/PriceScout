<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PriceScout — Compare Computer Accessory Prices')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 font-sans antialiased">
    <main class="flex-1 flex flex-col">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200/80 bg-white py-5 px-4">
        <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p class="font-medium text-slate-600">PriceScout — Computer Accessories Price Comparison</p>
            <p>Prices normalized to PKR for comparison. Purchases are completed directly on each store's website.</p>
        </div>
    </footer>
</body>
</html>
