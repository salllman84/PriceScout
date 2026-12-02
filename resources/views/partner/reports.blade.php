@extends('layouts.partner')

@section('title', 'Price Disputes')
@section('heading', 'Shopper Price & Link Disputes — ' . $store->name)

@section('content')
<div class="inline-flex flex-wrap items-center rounded-xl bg-white border border-slate-200 p-1">
    @foreach ([
        'open' => 'Open ('.$counts['open'].')',
        'resolved' => 'Resolved ('.$counts['resolved'].')',
        'dismissed' => 'Dismissed ('.$counts['dismissed'].')',
        'all' => 'All',
    ] as $key => $label)
        <a
            href="{{ route('partner.reports', ['status' => $key]) }}"
            class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ $activeStatus === $key ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
        >
            {{ $label }}
        </a>
    @endforeach
</div>

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    @if ($reports->total() > 0)
        <div class="divide-y divide-slate-100">
            @foreach ($reports as $report)
                <div class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-rose-100 text-rose-800">
                            {{ $report->issueLabel() }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $report->status === 'open' ? 'bg-amber-100 text-amber-800' : ($report->status === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600') }}">
                            {{ $report->status }}
                        </span>
                        @if ($report->product)
                            <a href="{{ route('product.show', $report->product->slug) }}" target="_blank" class="text-sm font-bold text-slate-900 hover:text-teal-700">
                                {{ $report->product->displayTitle() }}
                            </a>
                        @endif
                    </div>

                    @if ($report->listing)
                        <div class="text-xs text-slate-600">
                            Listing: <span class="font-semibold">{{ $report->listing->raw_title }}</span>
                            ({{ $report->listing->formattedNormalizedPricePkr() }})
                        </div>
                    @endif

                    @if ($report->details)
                        <p class="text-xs text-slate-700 bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2">
                            <strong>Shopper Note:</strong> {{ $report->details }}
                        </p>
                    @endif

                    @if ($report->merchant_response)
                        <p class="text-xs text-teal-900 bg-teal-50 border border-teal-200 rounded-xl px-3 py-2">
                            <strong>Your Submitted Response ({{ $report->merchant_responded_at?->diffForHumans() }}):</strong> {{ $report->merchant_response }}
                        </p>
                    @endif

                    <form method="POST" action="{{ route('partner.reports.respond', $report) }}" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input
                            type="text"
                            name="merchant_response"
                            required
                            value="{{ old('merchant_response', $report->merchant_response) }}"
                            placeholder="Explain price correction, stock status, or updated listing note..."
                            class="flex-1 min-h-[36px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-900 focus:bg-white focus:border-teal-500 focus:outline-none"
                        >
                        <button type="submit" class="min-h-[36px] px-4 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold cursor-pointer shrink-0">
                            {{ $report->merchant_response ? 'Update Response' : 'Submit Response' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-8 text-center text-sm text-slate-500">
            No shopper reports found for {{ $store->name }} in this status.
        </div>
    @endif
</section>

@if ($reports->hasPages())
    <div>{{ $reports->links() }}</div>
@endif
@endsection
