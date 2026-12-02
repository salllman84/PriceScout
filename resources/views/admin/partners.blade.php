@extends('layouts.admin')

@php
    $canManage = auth()->user()->hasPermission('partners.manage');
@endphp

@section('title', 'Partner Onboarding Pipeline')
@section('heading', 'B2B Partner Lead Pipeline (State Machine)')

@section('content')

@if (!empty($transitionError))
    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
        {{ $transitionError }}
    </div>
@endif

{{-- Pipeline Stage Filters --}}
<div class="flex flex-wrap items-center gap-2">
    <a
        href="{{ route('admin.partners.index') }}"
        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $activeStatus === null ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
    >
        All ({{ number_format($totalLeads) }})
    </a>

    @foreach ($states as $state)
        @php
            $count = (int) ($stateCounts[$state->key()] ?? 0);
        @endphp
        <a
            href="{{ route('admin.partners.index', ['status' => $state->key()]) }}"
            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $activeStatus === $state->key() ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
        >
            {{ $state->label() }} ({{ number_format($count) }})
        </a>
    @endforeach
</div>

<div class="space-y-4">
    @forelse ($leads as $lead)
        @php
            $state = $lead->state();
            $allowed = $state->allowedTransitions();
        @endphp
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900">{{ $lead->store_name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $state->badgeClasses() }}">
                            {{ $state->label() }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700">
                            {{ $lead->interestLabel() }}
                        </span>
                    </div>

                    <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a href="{{ $lead->website_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-700 hover:underline font-medium">
                            {{ $lead->website_url }}
                        </a>
                        <span>Contact: <strong>{{ $lead->contact_name }}</strong> ({{ $lead->contact_email }})</span>
                        @if ($lead->contact_phone)
                            <span>Phone: {{ $lead->contact_phone }}</span>
                        @endif
                        @if ($lead->monthly_catalog_size)
                            <span>Est. Catalog: {{ number_format($lead->monthly_catalog_size) }} SKUs</span>
                        @endif
                    </div>

                    @if ($lead->notes)
                        <p class="text-xs text-slate-600 bg-slate-50 rounded-xl border border-slate-100 px-3 py-2">
                            <strong>Applicant Notes:</strong> {{ $lead->notes }}
                        </p>
                    @endif

                    @if ($lead->internal_notes)
                        <p class="text-xs text-indigo-900 bg-indigo-50/70 rounded-xl border border-indigo-100 px-3 py-2">
                            <strong>Internal Ops Notes:</strong> {{ $lead->internal_notes }}
                        </p>
                    @endif
                </div>

                <div class="text-xs text-slate-400 shrink-0 lg:text-right">
                    <div>Submitted {{ $lead->created_at?->diffForHumans() }}</div>
                    @if ($lead->assignee)
                        <div class="text-slate-600 mt-0.5">Owner: {{ $lead->assignee->name }}</div>
                    @endif
                </div>
            </div>

            @if ($canManage && $allowed !== [])
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">
                        Allowed Transitions:
                    </span>
                    @foreach ($allowed as $targetKey)
                        @php
                            $targetState = \App\Domain\Partners\States\LeadStateFactory::make($targetKey);
                        @endphp
                        <form method="POST" action="{{ route('admin.partners.transition', $lead) }}" class="inline-flex items-center gap-1.5">
                            @csrf
                            <input type="hidden" name="target_status" value="{{ $targetKey }}">
                            <input
                                type="text"
                                name="internal_notes"
                                placeholder="Optional note..."
                                class="w-36 min-h-[30px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-indigo-500 focus:outline-none"
                            >
                            <button
                                type="submit"
                                class="min-h-[30px] px-3 py-1 rounded-lg text-xs font-semibold border transition cursor-pointer {{ $targetKey === 'declined' ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }}"
                            >
                                Move to {{ $targetState->label() }}
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            No partner inquiries in this stage yet. Public applications submitted at <code class="text-indigo-700">/partner-with-us</code> appear here.
        </div>
    @endforelse
</div>

@if ($leads->hasPages())
    <div>{{ $leads->links() }}</div>
@endif
@endsection
