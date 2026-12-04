<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Access Restricted — PriceScout</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex items-center justify-center px-4 py-12 antialiased">
    @php
        $backRoute = url('/');
        $backLabel = 'Back to PriceScout Home';

        try {
            if (auth()->check()) {
                $user = auth()->user();
                if ($user->roleProfile()->can('partner.overview')) {
                    $backRoute = route('partner.overview');
                    $backLabel = 'Return to Partner Portal';
                } elseif ($user->roleProfile()->can('overview.view')) {
                    $backRoute = route('admin.dashboard');
                    $backLabel = 'Return to Admin Overview';
                }
            }
        } catch (\Throwable) {
            // Fall back safely to home
        }
    @endphp

    <main class="max-w-lg w-full bg-white rounded-3xl border border-slate-200 shadow-sm p-8 text-center space-y-6">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
        </div>

        <div class="space-y-2">
            <div class="text-xs font-extrabold uppercase tracking-wider text-rose-600">HTTP 403 · Access Restricted</div>
            <h1 class="text-2xl font-extrabold text-slate-900">You don't have permission to access this section</h1>
            <p class="text-sm text-slate-600">
                {{ $exception?->getMessage() ?: 'Your active role does not grant access to this resource. Contact a Super Admin if you believe this permission is required.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a href="{{ $backRoute }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition">
                {{ $backLabel }} →
            </a>
            <a href="{{ url('/') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                Public Storefront
            </a>
        </div>
    </main>
</body>
</html>
