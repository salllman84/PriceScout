<?php

namespace App\Http\Controllers;

use App\Models\StoreListing;
use Illuminate\Http\RedirectResponse;

/**
 * Tracks outbound store referral clicks and redirects the visitor cleanly
 * to the merchant's direct product page.
 */
class OutboundClickController extends Controller
{
    public function __invoke(StoreListing $listing): RedirectResponse
    {
        $url = trim((string) $listing->product_url);
        abort_unless($url !== '' && preg_match('/^https?:\/\//i', $url) === 1, 404);

        $listing->increment('outbound_clicks');

        return redirect()->away($url);
    }
}
