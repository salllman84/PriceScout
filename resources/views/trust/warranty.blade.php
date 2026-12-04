@extends('layouts.app')

@section('title', 'Warranty, Returns & Wholesale Terms | PriceScout')
@section('meta_description', 'Understand PriceScout external store purchases vs. PriceScout Direct charging cable replacement warranty, sample packs, and bulk courier dispatch terms.')
@section('canonical_url', route('trust.warranty'))

@section('content')
<div class="max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6 flex-1">
    <header class="space-y-2">
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-semibold">
            Buyer &amp; Shopkeeper Terms
        </span>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">Warranty, Returns &amp; Dispatch Policy</h1>
        <p class="text-xs sm:text-sm text-slate-600">Clear rules for third-party comparison listings and first-party PriceScout Direct cables.</p>
    </header>

    <div class="space-y-5 text-xs sm:text-sm text-slate-700 leading-relaxed">
        <section class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-2">
            <h2 class="text-base font-bold text-slate-900">1. Purchases Made at External Partner Stores</h2>
            <p>
                PriceScout compares prices across independent Pakistani and UK tech retailers. For items purchased through an external merchant's website (such as Czone, ZAH Computers, PriceOye, Mega.pk, Paklap, or Overclockers UK), checkout, warranty claims, dead-on-arrival exchanges, and courier terms are handled directly under that seller's store warranty policy.
            </p>
        </section>

        <section class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">2. PriceScout Direct Manufactured Cables</h2>
            <ul class="list-disc pl-5 space-y-2">
                <li>
                    <strong>Official Replacement Warranty:</strong> Every cable sold through <a href="{{ route('wholesale.index') }}" class="text-indigo-600 font-semibold hover:underline">/wholesale</a> carries its published replacement warranty period (6–12 months depending on SKU) covering manufacturing connector faults and charging/data failures with no physical tear or burn damage.
                </li>
                <li>
                    <strong>Shopkeeper Sample Packs:</strong> Bulk B2B buyers can order low-cost 5-piece evaluation sample packs via Cash on Delivery or Bank Transfer before committing to 100 / 200 / 500+ piece cartons.
                </li>
                <li>
                    <strong>Bulk Order Settlement &amp; Courier Dispatch:</strong> Single-unit retail and sample-pack orders support Cash on Delivery (COD), Bank Transfer, or Advance Partial settlement. Bulk wholesale cartons require Bank Transfer or 25% Advance + Balance due to high cargo freight volume.
                </li>
                <li>
                    <strong>Support &amp; Claims Desk:</strong> Keep your <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">PS-YYYY-XXXX</code> Order Number ready on <a href="{{ route('order.track') }}" class="text-indigo-600 font-semibold hover:underline">/track-order</a> or contact our Wholesale Support WhatsApp ({{ $whatsappNumber ?: 'listed on your invoice' }}).
                </li>
            </ul>
        </section>
    </div>
</div>
@endsection
