<?php

namespace App\Http\Controllers\PartnerPortal;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Self-service Merchant Store Profile settings (/partner/profile).
 * Deliberately excludes commercial controls (cpc_rate_pkr, is_verified_partner, is_active).
 */
class PartnerProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function show(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');

        return view('partner.profile', [
            'store' => $store,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');

        $validated = $request->validate([
            'shipping_summary' => ['nullable', 'string', 'max:160'],
            'warranty_summary' => ['nullable', 'string', 'max:160'],
            'partner_contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        $before = [
            'shipping_summary' => $store->shipping_summary,
            'warranty_summary' => $store->warranty_summary,
            'partner_contact_email' => $store->partner_contact_email,
        ];

        // Explicit field whitelist ensures merchants cannot tamper with cpc_rate_pkr or partner status.
        $store->update([
            'shipping_summary' => trim((string) ($validated['shipping_summary'] ?? '')) ?: null,
            'warranty_summary' => trim((string) ($validated['warranty_summary'] ?? '')) ?: null,
            'partner_contact_email' => trim((string) ($validated['partner_contact_email'] ?? '')) ?: null,
        ]);

        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'partner.profile_updated',
            target: $store,
            before: $before,
            after: [
                'shipping_summary' => $store->shipping_summary,
                'warranty_summary' => $store->warranty_summary,
                'partner_contact_email' => $store->partner_contact_email,
            ],
            request: $request,
        );

        return redirect()
            ->route('partner.profile')
            ->with('partner_status', 'Storefront shipping, warranty, and billing contact details updated.');
    }
}
