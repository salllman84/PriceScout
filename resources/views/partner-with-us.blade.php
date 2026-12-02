@extends('layouts.app')

@section('title', 'Partner With Us — List Your Tech Store on PriceScout')
@section('meta_description', 'Partner with PriceScout to drive high-intent PKR hardware & electronics shoppers to your store with bot-filtered CPC transparency.')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">
    <header class="text-center space-y-3">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
            B2B Store Partnerships
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Reach High-Intent Pakistani Tech Buyers
        </h1>
        <p class="max-w-2xl mx-auto text-sm sm:text-base text-slate-600">
            PriceScout connects ready-to-buy shoppers across PC components, laptops, mobile phones, tablets, and accessories directly to {{ $activeStoresCount }} trusted storefronts—with zero registration friction and transparent, bot-filtered referral attribution.
        </p>
    </header>

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-1.5">
            <h2 class="text-sm font-bold text-slate-900">Bot-Filtered Click Billing</h2>
            <p class="text-xs text-slate-600">Automated crawler traffic and 10-minute duplicate clicks are excluded automatically before CPC statements are issued.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-1.5">
            <h2 class="text-sm font-bold text-slate-900">Direct Store Checkout</h2>
            <p class="text-xs text-slate-600">Every listing routes directly to your own product URL with optional UTM tags or custom affiliate parameters.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-1.5">
            <h2 class="text-sm font-bold text-slate-900">Verified Trust Badges</h2>
            <p class="text-xs text-slate-600">Verified Partners display shipping and official warranty chips right next to store price offers.</p>
        </div>
    </section>

    @if (session('partner_submitted'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
            {{ session('partner_submitted') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 sm:p-8">
        <h2 class="text-lg font-bold text-slate-900">Apply for Merchant Inclusion</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5 mb-5">
            No account needed—submit your store details below and our onboarding team will review your catalog feed.
        </p>

        <form method="POST" action="{{ route('partners.public.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf

            <div>
                <label for="partner-store-name" class="block text-xs font-semibold text-slate-700 mb-1">Store Name *</label>
                <input
                    id="partner-store-name"
                    type="text"
                    name="store_name"
                    required
                    value="{{ old('store_name') }}"
                    placeholder="e.g. Nexus Hardware Pakistan"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="partner-website-url" class="block text-xs font-semibold text-slate-700 mb-1">Store Website URL *</label>
                <input
                    id="partner-website-url"
                    type="url"
                    name="website_url"
                    required
                    value="{{ old('website_url') }}"
                    placeholder="https://yourstore.pk"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="partner-contact-name" class="block text-xs font-semibold text-slate-700 mb-1">Contact Person *</label>
                <input
                    id="partner-contact-name"
                    type="text"
                    name="contact_name"
                    required
                    value="{{ old('contact_name') }}"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="partner-contact-email" class="block text-xs font-semibold text-slate-700 mb-1">Business Email *</label>
                <input
                    id="partner-contact-email"
                    type="email"
                    name="contact_email"
                    required
                    value="{{ old('contact_email') }}"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="partner-phone" class="block text-xs font-semibold text-slate-700 mb-1">Phone / WhatsApp (Optional)</label>
                <input
                    id="partner-phone"
                    type="text"
                    name="contact_phone"
                    value="{{ old('contact_phone') }}"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="partner-catalog-size" class="block text-xs font-semibold text-slate-700 mb-1">Approx. Active SKU Count (Optional)</label>
                <input
                    id="partner-catalog-size"
                    type="number"
                    min="1"
                    name="monthly_catalog_size"
                    value="{{ old('monthly_catalog_size') }}"
                    placeholder="e.g. 850"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div class="sm:col-span-2">
                <label for="partner-interest-type" class="block text-xs font-semibold text-slate-700 mb-1">Partnership Program *</label>
                <select
                    id="partner-interest-type"
                    name="interest_type"
                    required
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                    @foreach ($interestTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('interest_type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="partner-notes" class="block text-xs font-semibold text-slate-700 mb-1">Additional Details (Categories stocked, warranty terms, feed URL)</label>
                <textarea
                    id="partner-notes"
                    name="notes"
                    rows="3"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >{{ old('notes') }}</textarea>
            </div>

            <div class="sm:col-span-2 flex justify-end">
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer"
                >
                    Submit Partnership Inquiry
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
