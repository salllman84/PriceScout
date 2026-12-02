<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Price Drop Alert — PriceScout</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; color: #0f172a; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px;">
        <div style="font-weight: 800; font-size: 18px; color: #4f46e5; margin-bottom: 12px;">
            PriceScout Price Drop Alert
        </div>

        <h1 style="font-size: 20px; margin: 0 0 12px 0;">
            {{ $alert->product?->displayTitle() ?? 'Tracked Product' }}
        </h1>

        <p style="font-size: 14px; color: #475569; line-height: 1.6; margin: 0 0 16px 0;">
            Good news — the lowest PKR offer just dropped to or below your target price of
            <strong>Rs. {{ number_format($alert->target_price_pkr) }}</strong>.
        </p>

        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #047857;">Current Lowest Price</div>
            <div style="font-size: 26px; font-weight: 800; color: #065f46; margin-top: 4px;">
                Rs. {{ number_format($currentMinPricePkr) }}
            </div>
            <div style="font-size: 13px; color: #047857; margin-top: 4px;">
                Available at <strong>{{ $cheapestStoreName }}</strong>
            </div>
        </div>

        @if ($alert->product?->slug)
            <p style="margin: 0 0 24px 0;">
                <a
                    href="{{ route('product.show', $alert->product->slug) }}"
                    style="display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 14px; padding: 12px 20px; border-radius: 10px;"
                >
                    Compare Offers &amp; Buy →
                </a>
            </p>
        @endif

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">

        <p style="font-size: 12px; color: #64748b; margin: 0;">
            You received this one-time alert without needing a PriceScout account.
            <a href="{{ route('alerts.unsubscribe', $alert->unsubscribe_token) }}" style="color: #4f46e5;">
                Unsubscribe immediately
            </a>.
        </p>
    </div>
</body>
</html>
