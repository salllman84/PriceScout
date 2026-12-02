<?php

namespace App\Domain\Monetization;

use App\Models\OutboundClickEvent;
use App\Models\StoreListing;
use Illuminate\Http\Request;

/**
 * Decorator-style click quality filter flagging automated bots/crawlers and
 * 10-minute duplicate listing clicks as non-billable using salted IP hashes.
 */
class BotClickFilter
{
    private const BOT_USER_AGENT_PATTERN = '/bot|crawler|spider|curl|wget|python-requests|headless|lighthouse|ahrefs|semrush/i';

    private const DUPLICATE_WINDOW_MINUTES = 10;

    /**
     * Detect whether the given User-Agent matches known crawler/bot signatures.
     */
    public function isBotUserAgent(?string $userAgent): bool
    {
        $ua = trim((string) ($userAgent ?? ''));

        return $ua !== '' && preg_match(self::BOT_USER_AGENT_PATTERN, $ua) === 1;
    }

    /**
     * Evaluate whether an outbound click is valid & billable without blocking shopper navigation.
     *
     * @return array{is_valid_billable: bool, filter_reason: ?string, ip_hash: ?string}
     */
    public function evaluate(Request $request, StoreListing $listing): array
    {
        $ipHash = $this->hashIp($request->ip());
        $userAgent = trim((string) ($request->userAgent() ?? ''));

        if ($userAgent === '' || $this->isBotUserAgent($userAgent)) {
            return [
                'is_valid_billable' => false,
                'filter_reason' => 'bot_user_agent',
                'ip_hash' => $ipHash,
            ];
        }

        if ($ipHash !== null) {
            $isDuplicate = OutboundClickEvent::query()
                ->where('store_listing_id', $listing->id)
                ->where('ip_hash', $ipHash)
                ->where('clicked_at', '>=', now()->subMinutes(self::DUPLICATE_WINDOW_MINUTES))
                ->exists();

            if ($isDuplicate) {
                return [
                    'is_valid_billable' => false,
                    'filter_reason' => 'duplicate_window',
                    'ip_hash' => $ipHash,
                ];
            }
        }

        return [
            'is_valid_billable' => true,
            'filter_reason' => null,
            'ip_hash' => $ipHash,
        ];
    }

    public function hashIp(?string $ip): ?string
    {
        $trimmed = trim((string) ($ip ?? ''));
        if ($trimmed === '') {
            return null;
        }

        $salt = (string) config('app.key', 'pricescout-salt');

        return hash('sha256', $salt.'|'.$trimmed);
    }
}
