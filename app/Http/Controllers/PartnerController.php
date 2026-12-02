<?php

namespace App\Http\Controllers;

use App\Domain\Webhooks\WebhookDispatcherService;
use App\Models\PartnerLead;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Public B2B merchant partnership pitch page and throttled inquiry capture (/partner-with-us).
 * Preserves PriceScout's 100% login-free storefront for both shoppers and incoming store applicants.
 */
class PartnerController extends Controller
{
    public function show(): View
    {
        return view('partner-with-us', [
            'activeStoresCount' => Store::query()->where('is_active', true)->count(),
            'interestTypes' => PartnerLead::INTEREST_TYPES,
        ]);
    }

    public function store(Request $request, WebhookDispatcherService $webhookDispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:160'],
            'website_url' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (preg_match('/^https?:\/\//i', trim((string) $value)) !== 1) {
                        $fail('Website URL must start with http:// or https://');
                    }
                },
            ],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'monthly_catalog_size' => ['nullable', 'integer', 'min:1', 'max:5000000'],
            'interest_type' => ['required', 'string', 'in:'.implode(',', array_keys(PartnerLead::INTEREST_TYPES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $lead = PartnerLead::query()->create([
            'store_name' => trim($validated['store_name']),
            'website_url' => trim($validated['website_url']),
            'contact_name' => trim($validated['contact_name']),
            'contact_email' => trim($validated['contact_email']),
            'contact_phone' => trim((string) ($validated['contact_phone'] ?? '')) ?: null,
            'monthly_catalog_size' => $validated['monthly_catalog_size'] ?? null,
            'interest_type' => $validated['interest_type'],
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'status' => 'new',
        ]);

        $webhookDispatcher->dispatch('partner_lead.created', [
            'lead_id' => $lead->id,
            'store_name' => $lead->store_name,
            'interest_type' => $lead->interest_type,
            'summary' => "New merchant inquiry from {$lead->store_name} ({$lead->interest_type})",
        ]);

        return redirect()
            ->route('partners.public')
            ->with('partner_submitted', 'Thank you! Your merchant partnership inquiry has been logged. Our partnerships team will reach out shortly.');
    }
}
