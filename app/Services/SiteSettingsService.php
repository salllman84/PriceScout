<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Provides cached access to marketing & monetization site settings
 * (announcement banner, GA4, Google Search Console verification, AdSense).
 */
class SiteSettingsService
{
    public const CACHE_KEY = 'pricescout:site_settings';

    public const CACHE_TTL_MINUTES = 30;

    public const MANAGED_KEYS = [
        'announcement_enabled',
        'announcement_text',
        'announcement_url',
        'ga4_measurement_id',
        'search_console_meta',
        'adsense_enabled',
        'adsense_client_id',
        'commerce_whatsapp_number',
        'commerce_bank_details',
    ];

    /**
     * Load all persisted settings as a string-keyed map with safe boot-time fallback.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        try {
            return Cache::remember(
                self::CACHE_KEY,
                now()->addMinutes(self::CACHE_TTL_MINUTES),
                fn (): array => SiteSetting::query()
                    ->pluck('value', 'key')
                    ->map(fn ($v) => (string) ($v ?? ''))
                    ->all()
            );
        } catch (Throwable) {
            return [];
        }
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $all = $this->all();

        if (! array_key_exists($key, $all)) {
            return $default;
        }

        return $all[$key];
    }

    public function announcementEnabled(): bool
    {
        return $this->get('announcement_enabled', '0') === '1'
            && trim((string) $this->get('announcement_text', '')) !== '';
    }

    public function announcementText(): string
    {
        return trim((string) $this->get('announcement_text', ''));
    }

    public function announcementUrl(): ?string
    {
        $url = trim((string) $this->get('announcement_url', ''));

        if ($url === '' || (preg_match('/^(https?:\/\/|\/)/i', $url) !== 1)) {
            return null;
        }

        return $url;
    }

    public function ga4MeasurementId(): ?string
    {
        $id = trim((string) $this->get('ga4_measurement_id', ''));

        return preg_match('/^G-[A-Z0-9]{4,20}$/i', $id) === 1 ? strtoupper($id) : null;
    }

    /**
     * Normalize either a raw Google Search Console token or full <meta ... content="..."> tag.
     */
    public function searchConsoleVerificationCode(): ?string
    {
        $raw = trim((string) $this->get('search_console_meta', ''));
        if ($raw === '') {
            return null;
        }

        if (preg_match('/content=["\']([^"\']+)["\']/i', $raw, $m) === 1) {
            $raw = trim($m[1]);
        }

        return $raw !== '' ? $raw : null;
    }

    public function adsenseEnabled(): bool
    {
        $stored = $this->get('adsense_enabled');
        if ($stored !== null && $stored !== '') {
            return $stored === '1';
        }

        return (bool) config('services.adsense.enabled', false);
    }

    public function adsenseClientId(): string
    {
        $stored = trim((string) ($this->get('adsense_client_id') ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        return trim((string) config('services.adsense.client_id', ''));
    }

    public function commerceWhatsappNumber(): string
    {
        return trim((string) ($this->get('commerce_whatsapp_number') ?? ''));
    }

    /**
     * Digits-only international WhatsApp format compatible with https://wa.me/{digits}.
     */
    public function commerceWhatsappDigits(): string
    {
        $raw = $this->commerceWhatsappNumber();
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return '923000000000';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) >= 10) {
            $digits = '92'.substr($digits, 1);
        }

        return $digits;
    }

    public function commerceBankDetails(): string
    {
        $stored = trim((string) ($this->get('commerce_bank_details') ?? ''));

        if ($stored !== '') {
            return $stored;
        }

        return 'Bank transfer instructions will be confirmed immediately on WhatsApp after order review.';
    }

    /**
     * Persist updated key-value settings and flush the cached copy immediately.
     *
     * @param  array<string, ?string>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! in_array($key, self::MANAGED_KEYS, true)) {
                continue;
            }

            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value ?? '']
            );
        }

        self::clearCache();
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
