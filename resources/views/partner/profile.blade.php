@extends('layouts.partner')

@section('title', 'Store Profile')
@section('heading', 'Storefront Shipping, Warranty & Contact Profile')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <form method="POST" action="{{ route('partner.profile.update') }}" class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
        @csrf
        <div>
            <h2 class="text-base font-bold text-slate-900">Public Trust &amp; Fulfillment Summary</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                These details display as compact trust chips on {{ $store->name }}'s offer rows across PriceScout product comparison pages.
            </p>
        </div>

        <div>
            <label for="partner-shipping" class="block text-xs font-semibold text-slate-700 mb-1">Shipping Summary</label>
            <input
                id="partner-shipping"
                type="text"
                name="shipping_summary"
                value="{{ old('shipping_summary', $store->shipping_summary) }}"
                placeholder="e.g. Nationwide COD • 2-4 days"
                class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-teal-500 focus:outline-none"
            >
        </div>

        <div>
            <label for="partner-warranty" class="block text-xs font-semibold text-slate-700 mb-1">Warranty Summary</label>
            <input
                id="partner-warranty"
                type="text"
                name="warranty_summary"
                value="{{ old('warranty_summary', $store->warranty_summary) }}"
                placeholder="e.g. Official Brand Warranty"
                class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-teal-500 focus:outline-none"
            >
        </div>

        <div>
            <label for="partner-email" class="block text-xs font-semibold text-slate-700 mb-1">Partner Billing / Ops Contact Email</label>
            <input
                id="partner-email"
                type="email"
                name="partner_contact_email"
                value="{{ old('partner_contact_email', $store->partner_contact_email) }}"
                placeholder="finance@yourstore.pk"
                class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-teal-500 focus:outline-none"
            >
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold cursor-pointer">
            Save Store Profile
        </button>
    </form>

    <aside class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-3 text-xs">
        <h2 class="text-sm font-bold text-slate-900">Contract &amp; Verification Status (Read-Only)</h2>
        <p class="text-slate-500">
            Commercial CPC terms and partner verification flags are managed exclusively by PriceScout Operations.
        </p>
        <div class="space-y-2 pt-2">
            <div class="flex items-center justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Verified Partner Badge</span>
                <span class="font-semibold {{ $store->is_verified_partner ? 'text-emerald-700' : 'text-slate-600' }}">
                    {{ $store->is_verified_partner ? 'Verified' : 'Standard Listing' }}
                </span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Agreed CPC Rate</span>
                <span class="font-bold text-slate-900 tabular-nums">Rs. {{ number_format((float) $store->cpc_rate_pkr, 2) }} / valid click</span>
            </div>
            <div class="flex items-center justify-between py-2">
                <span class="text-slate-500">Storefront Status</span>
                <span class="font-semibold {{ $store->is_active ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $store->is_active ? 'Active on PriceScout' : 'Paused' }}
                </span>
            </div>
        </div>
    </aside>
</div>
@endsection
