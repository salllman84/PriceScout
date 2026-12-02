@extends('layouts.admin')

@section('title', 'Price Reports')
@section('heading', 'Shopper Wrong-Price & Link Reports')

@section('content')
@if (!empty($transitionError))
    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 font-medium">
        {{ $transitionError }}
    </div>
@endif

<div class="inline-flex flex-wrap items-center rounded-xl bg-white border border-slate-200 p-1">
    @foreach ($states as $stateObj)
        @php $key = $stateObj->key(); @endphp
        <a
            href="{{ route('admin.reports.index', ['status' => $key]) }}"
            class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ $activeStatus === $key ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
        >
            {{ $stateObj->label() }} ({{ $counts[$key] ?? 0 }})
        </a>
    @endforeach
    <a
        href="{{ route('admin.reports.index', ['status' => 'all']) }}"
        class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ $activeStatus === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
    >
        All
    </a>
</div>

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    @if ($reports->total() > 0)
        <div class="divide-y divide-slate-100">
            @foreach ($reports as $report)
                @php
                    $reportState = $report->state();
                    $allowedNext = $reportState->allowedTransitions();
                @endphp
                <div class="p-5 flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-rose-100 text-rose-800">
                                {{ $report->issueLabel() }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $reportState->badgeClasses() }}">
                                {{ $reportState->label() }}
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

                        @if ($report->resolution_notes)
                            <div class="text-xs text-indigo-900 bg-indigo-50 border border-indigo-200 rounded-xl px-3 py-2">
                                <span class="font-semibold">Moderation Notes:</span> {{ $report->resolution_notes }}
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

                    @if (!empty($allowedNext))
                        <form method="POST" action="{{ route('admin.reports.status', $report) }}" class="flex flex-col items-stretch sm:items-end gap-2 shrink-0 w-full lg:w-72">
                            @csrf
                            <input
                                type="text"
                                name="resolution_notes"
                                value="{{ $report->resolution_notes }}"
                                placeholder="Optional moderation note..."
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none"
                            >
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                @foreach ($allowedNext as $nextKey)
                                    @php $nextState = \App\Domain\Reports\States\ReportStateFactory::make($nextKey); @endphp
                                    <button
                                        type="submit"
                                        name="status"
                                        value="{{ $nextKey }}"
                                        class="px-3 py-1.5 rounded-xl text-xs font-semibold cursor-pointer transition {{ $nextKey === 'resolved' ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : ($nextKey === 'in_review' ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'border border-slate-200 text-slate-700 hover:bg-slate-50') }}"
                                    >
                                        Move to {{ $nextState->label() }}
                                    </button>
                                @endforeach
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="p-8 text-center text-sm text-slate-500">
            No {{ $activeStatus === 'all' ? '' : str_replace('_', ' ', $activeStatus) }} reports found.
        </div>
    @endif
</section>

@if ($reports->hasPages())
    <div>{{ $reports->links() }}</div>
@endif

{{-- Zero-Login Price Drop Alerts Telemetry --}}
@if (isset($alertMetrics))
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Zero-Login Shopper Price Drop Alerts</h2>
                <p class="text-xs text-slate-500">Emails remain masked for shopper privacy; unsubscribed automatically via signed links.</p>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200 font-semibold tabular-nums">
                    Active: {{ number_format($alertMetrics['active_count']) }}
                </span>
                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold tabular-nums">
                    Triggered: {{ number_format($alertMetrics['triggered_count']) }}
                </span>
            </div>
        </div>

        @if ($alertMetrics['recent']->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="text-left text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-4 font-semibold">Shopper (Masked)</th>
                            <th class="py-2 pr-4 font-semibold">Product</th>
                            <th class="py-2 pr-4 font-semibold">Target Price</th>
                            <th class="py-2 pr-4 font-semibold">Status</th>
                            <th class="py-2 font-semibold">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($alertMetrics['recent'] as $alert)
                            <tr>
                                <td class="py-2 pr-4 font-mono text-slate-700">{{ $alert->maskedEmail() }}</td>
                                <td class="py-2 pr-4 text-slate-800 font-medium">
                                    @if ($alert->product)
                                        <a href="{{ route('product.show', $alert->product->slug) }}" target="_blank" class="hover:text-indigo-700">
                                            {{ $alert->product->displayTitle() }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-2 pr-4 tabular-nums font-semibold text-slate-900">Rs. {{ number_format($alert->target_price_pkr, 0) }}</td>
                                <td class="py-2 pr-4">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $alert->status === 'triggered' ? 'bg-emerald-100 text-emerald-800' : ($alert->status === 'active' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600') }}">
                                        {{ $alert->status }}
                                    </span>
                                </td>
                                <td class="py-2 text-slate-400">{{ $alert->created_at?->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500">No shopper price alerts registered yet.</p>
        @endif
    </section>
@endif
@endsection
