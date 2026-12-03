<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Currency\CurrencyRateService;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use App\Services\SiteSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Manages cached marketing & monetization settings, live FX exchange rates,
 * Google Analytics 4 ID, Search Console verification meta, and AdSense toggles.
 */
class AdminSettingsController extends Controller
{
    public function __construct(
        private readonly SiteSettingsService $settingsService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(CurrencyRateService $currencyRates): View
    {
        return view('admin.settings', [
            'settings' => [
                'announcement_enabled' => $this->settingsService->announcementEnabled(),
                'announcement_text' => (string) $this->settingsService->get('announcement_text', ''),
                'announcement_url' => (string) $this->settingsService->get('announcement_url', ''),
                'ga4_measurement_id' => (string) $this->settingsService->get('ga4_measurement_id', ''),
                'search_console_meta' => (string) $this->settingsService->get('search_console_meta', ''),
                'adsense_enabled' => $this->settingsService->adsenseEnabled(),
                'adsense_client_id' => $this->settingsService->adsenseClientId(),
                'commerce_whatsapp_number' => $this->settingsService->commerceWhatsappNumber(),
                'commerce_bank_details' => $this->settingsService->commerceBankDetails(),
            ],
            'currencyRates' => $currencyRates->allRates(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcement_text' => ['nullable', 'string', 'max:250'],
            'announcement_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && preg_match('/^(https?:\/\/|\/)/i', $trimmed) !== 1) {
                        $fail('Announcement link must start with https://, http://, or /.');
                    }
                },
            ],
            'ga4_measurement_id' => [
                'nullable',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && preg_match('/^G-[A-Z0-9]{4,20}$/i', $trimmed) !== 1) {
                        $fail('GA4 Measurement ID must follow the G-XXXXXXXX format.');
                    }
                },
            ],
            'search_console_meta' => ['nullable', 'string', 'max:255'],
            'adsense_client_id' => ['nullable', 'string', 'max:64'],
            'commerce_whatsapp_number' => ['nullable', 'string', 'max:32'],
            'commerce_bank_details' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = $this->settingsService->all();
        $after = [
            'announcement_enabled' => $request->boolean('announcement_enabled') ? '1' : '0',
            'announcement_text' => trim((string) ($validated['announcement_text'] ?? '')),
            'announcement_url' => trim((string) ($validated['announcement_url'] ?? '')),
            'ga4_measurement_id' => strtoupper(trim((string) ($validated['ga4_measurement_id'] ?? ''))),
            'search_console_meta' => trim((string) ($validated['search_console_meta'] ?? '')),
            'adsense_enabled' => $request->boolean('adsense_enabled') ? '1' : '0',
            'adsense_client_id' => trim((string) ($validated['adsense_client_id'] ?? '')),
            'commerce_whatsapp_number' => preg_replace('/[^\d+]/', '', (string) ($validated['commerce_whatsapp_number'] ?? '')) ?? '',
            'commerce_bank_details' => trim((string) ($validated['commerce_bank_details'] ?? '')),
        ];

        $this->settingsService->setMany($after);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'settings.updated',
            target: null,
            before: $before,
            after: $after,
            request: $request,
        );

        return redirect()
            ->route('admin.settings.index')
            ->with('admin_status', 'Marketing & site settings saved.');
    }

    public function clearCache(Request $request): RedirectResponse
    {
        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'cache.cleared',
            target: null,
            before: null,
            after: ['keys' => [
                CatalogNavigationService::CACHE_KEY_MENU,
                CatalogNavigationService::CACHE_KEY_HOME,
                SiteSettingsService::CACHE_KEY,
            ]],
            request: $request,
        );

        return back()->with('admin_status', 'Navigation, homepage & site settings cache cleared.');
    }

    public function updateCurrency(Request $request, CurrencyRateService $currencyRates): RedirectResponse
    {
        $validated = $request->validate([
            'currency_code' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z]{3,10}$/'],
            'rate_to_pkr' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'spread_percent' => ['required', 'numeric', 'min:0', 'max:50'],
        ]);

        $code = strtoupper(trim((string) $validated['currency_code']));
        if ($code === 'PKR') {
            return back()->withErrors(['currency_code' => 'PKR is the base currency and remains fixed at 1.0000.']);
        }

        $rate = $currencyRates->updateRate(
            $code,
            (float) $validated['rate_to_pkr'],
            (float) $validated['spread_percent']
        );

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'currency.updated',
            target: $rate,
            before: null,
            after: [
                'currency_code' => $rate->currency_code,
                'rate_to_pkr' => $rate->rate_to_pkr,
                'spread_percent' => $rate->spread_percent,
                'effective_rate' => $rate->effectiveRate(),
            ],
            request: $request,
        );

        return back()->with('admin_status', "Updated {$rate->currency_code} → PKR rate ({$rate->effectiveRate()} effective).");
    }

    public function syncCurrency(Request $request, CurrencyRateService $currencyRates): RedirectResponse
    {
        try {
            $summary = $currencyRates->syncFromApi();

            $this->auditLogger->log(
                actor: $request->user(),
                action: 'currency.synced',
                target: null,
                before: null,
                after: $summary,
                request: $request,
            );

            return back()->with(
                'admin_status',
                'Synced live FX rates for '.implode(', ', $summary['updated']).'.'
            );
        } catch (Throwable $e) {
            return back()->withErrors(['currency' => 'Live FX sync failed: '.$e->getMessage()]);
        }
    }
}
