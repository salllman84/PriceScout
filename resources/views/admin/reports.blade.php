@extends('layouts.admin')

@section('title', 'Price Reports')
@section('heading', 'Shopper Wrong-Price & Link Reports')

@section('content')
<div class="inline-flex flex-wrap items-center rounded-xl bg-white border border-slate-200 p-1">
    @foreach ([
        'open' => 'Open ('.$counts['open'].')',
        'resolved' => 'Resolved ('.$counts['resolved'].')',
        'dismissed' => 'Dismissed ('.$counts['dismissed'].')',
        'all' => 'All',
    ] as $key => $label)
        <a
            href="{{ route('admin.reports.index', ['status' => $key]) }}"
            class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ $activeStatus === $key ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
        >
            {{ $label }}
        </a>
    @endforeach
</div>

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    @if ($reports->total() > 0)
        <div class="divide-y divide-slate-100">
            @foreach ($reports as $report)
                <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-rose-100 text-rose-800">
                                {{ $report->issueLabel() }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $report->status === 'open' ? 'bg-amber-100 text-amber-800' : ($report->status === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600') }}">
                                {{ $report->status }}
                            </span>
                            @if ($report->product)
                                <a href="{{ route('product.show', $report->product->slug) }}" target="_blank" class="text-sm font-bold text-slate-900 hover:text-indigo-700">
                                    {{ $report->product->displayTitle() }}
                                </a>
                            @endif
                        </div>

                        @if ($report->listing)
                            <div class="text-xs text-slate-600">
                                Store listing: <span class="font-semibold">{{ $report->listing->store?->name ?? 'Unknown' }}</span>
                                ({{ $report->listing->formattedNormalizedPricePkr() }})
                                — <a href="{{ $report->listing->product_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">Direct link ↗</a>
                            </div>
                        @endif

                        @if ($report->details)
                            <p class="text-xs sm:text-sm text-slate-700 bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2">
                                {{ $report->details }}
                            </p>
                        @endif

                        @if ($report->merchant_response)
                            <div class="text-xs sm:text-sm text-teal-900 bg-teal-50 border border-teal-200 rounded-xl px-3 py-2 space-y-0.5">
                                <div class="text-[11px] font-bold uppercase tracking-wide text-teal-700">
                                    Merchant Partner Response
                                    @if ($report->merchant_responded_at)
                                        · {{ $report->merchant_responded_at->diffForHumans() }}
                                    @endif
                                </div>
                                <p>{{ $report->merchant_response }}</p>
                            </div>
                        @endif

                        <div class="text-[11px] text-slate-400">
                            Reported {{ $report->created_at?->diffForHumans() }}
                            @if ($report->reporter_ip)
                                · IP {{ $report->reporter_ip }}
                            @endif
                            @if ($report->resolver)
                                · Handled by {{ $report->resolver->name }} {{ $report->resolved_at?->diffForHumans() }}
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($report->status !== 'resolved')
                            <form method="POST" action="{{ route('admin.reports.status', $report) }}">
                                @csrf
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                                    Mark Resolved
                                </button>
                            </form>
                        @endif

                        @if ($report->status !== 'dismissed')
                            <form method="POST" action="{{ route('admin.reports.status', $report) }}">
                                @csrf
                                <input type="hidden" name="status" value="dismissed">
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Dismiss
                                </button>
                            </form>
                        @endif

                        @if ($report->status !== 'open')
                            <form method="POST" action="{{ route('admin.reports.status', $report) }}">
                                @csrf
                                <input type="hidden" name="status" value="open">
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-amber-200 text-xs font-semibold text-amber-800 hover:bg-amber-50 cursor-pointer">
                                    Reopen
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-8 text-center text-sm text-slate-500">
            No {{ $activeStatus === 'all' ? '' : $activeStatus }} reports found.
        </div>
    @endif
</section>

@if ($reports->hasPages())
    <div>{{ $reports->links() }}</div>
@endif
@endsection
