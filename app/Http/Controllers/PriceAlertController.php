<?php

namespace App\Http\Controllers;

use App\Models\PriceAlert;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Zero-account shopper price drop alerts using simple email + signed unsubscribe tokens.
 */
class PriceAlertController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->whereHas('listings', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'target_price_pkr' => ['required', 'integer', 'min:100', 'max:100000000'],
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $targetPrice = (int) $validated['target_price_pkr'];

        $existing = PriceAlert::query()
            ->where('product_id', $product->id)
            ->where('email', $email)
            ->where('status', PriceAlert::STATUS_ACTIVE)
            ->first();

        if ($existing !== null) {
            $existing->update(['target_price_pkr' => $targetPrice]);
        } else {
            PriceAlert::query()->create([
                'product_id' => $product->id,
                'email' => $email,
                'target_price_pkr' => $targetPrice,
                'unsubscribe_token' => Str::random(64),
                'status' => PriceAlert::STATUS_ACTIVE,
            ]);
        }

        return back()->with(
            'alert_status',
            'Price drop alert active! We will email '.$email.' when '.$product->displayTitle().' hits Rs. '.number_format($targetPrice).' or less.'
        );
    }

    public function unsubscribe(string $token): View
    {
        $alert = PriceAlert::query()
            ->with('product:id,slug,normalized_title,brand,model_number')
            ->where('unsubscribe_token', $token)
            ->firstOrFail();

        if ($alert->status !== PriceAlert::STATUS_UNSUBSCRIBED) {
            $alert->update(['status' => PriceAlert::STATUS_UNSUBSCRIBED]);
        }

        return view('alerts.unsubscribed', [
            'alert' => $alert,
        ]);
    }
}
