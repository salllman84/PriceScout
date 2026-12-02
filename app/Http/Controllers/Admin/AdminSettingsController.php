<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use App\Services\SiteSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manages cached marketing & monetization settings: announcement banner,
 * Google Analytics 4 ID, Search Console verification meta, and AdSense toggles.
 */
class AdminSettingsController extends Controller
{
    public function __construct(
        private readonly SiteSettingsService $settingsService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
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
            ],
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
}
