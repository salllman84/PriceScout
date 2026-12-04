<?php

namespace App\Http\Controllers;

use App\Services\CatalogNavigationService;
use App\Services\SiteSettingsService;
use Illuminate\Contracts\View\View;

/**
 * Renders zero-login public Trust, Privacy, and Warranty policy pages.
 */
class TrustPageController extends Controller
{
    public function __construct(
        private readonly CatalogNavigationService $navigationService,
        private readonly SiteSettingsService $settingsService,
    ) {}

    public function about(): View
    {
        return view('trust.about', [
            'activeStoreCount' => $this->navigationService->getActiveStoreCount(),
        ]);
    }

    public function privacy(): View
    {
        return view('trust.privacy');
    }

    public function warranty(): View
    {
        return view('trust.warranty', [
            'whatsappNumber' => $this->settingsService->commerceWhatsappNumber(),
            'whatsappDigits' => $this->settingsService->commerceWhatsappDigits(),
        ]);
    }
}
