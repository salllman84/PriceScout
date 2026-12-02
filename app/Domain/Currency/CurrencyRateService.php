<?php

namespace App\Domain\Currency;

use App\Models\CurrencyRate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Manages cached FX conversion multipliers (with spread buffer support)
 * and 1-click admin live FX sync via open.er-api.com/v6/latest/PKR.
 */
class CurrencyRateService
{
    public const CACHE_KEY = 'pricescout:currency_rates';

    public const CACHE_TTL_MINUTES = 30;

    public const SYNC_API_URL = 'https://open.er-api.com/v6/latest/PKR';

    /**
     * In-process memoized rates to avoid repeated cache queries during large scrapes.
     *
     * @var array<string, float>|null
     */
    private ?array $memoryRates = null;

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);

        if (app()->bound(self::class)) {
            app(self::class)->resetMemoryCache();
        }
    }

    public function resetMemoryCache(): void
    {
        $this->memoryRates = null;
    }

    /**
     * Return cached effective PKR multipliers keyed by uppercase currency code.
     * Falls back cleanly to config/currency.php during early boot or DB unavailability.
     *
     * @return array<string, float>
     */
    public function getEffectiveRates(): array
    {
        if ($this->memoryRates !== null) {
            return $this->memoryRates;
        }

        $fallback = [];
        foreach ((array) config('currency.rates', ['PKR' => 1.0, 'GBP' => 350.0]) as $code => $rate) {
            $fallback[strtoupper((string) $code)] = (float) $rate;
        }
        $fallback['PKR'] = 1.0;

        try {
            $cached = Cache::remember(self::CACHE_KEY, now()->addMinutes(self::CACHE_TTL_MINUTES), function (): array {
                if (! Schema::hasTable('currency_rates')) {
                    return [];
                }

                $map = ['PKR' => 1.0];
                foreach (CurrencyRate::query()->get() as $row) {
                    $code = strtoupper(trim((string) $row->currency_code));
                    if ($code !== '' && $code !== 'PKR') {
                        $map[$code] = $row->effectiveRate();
                    }
                }

                return $map;
            });

            $this->memoryRates = array_merge($fallback, $cached, ['PKR' => 1.0]);

            return $this->memoryRates;
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * @return Collection<int, CurrencyRate>
     */
    public function allRates(): Collection
    {
        if (! Schema::hasTable('currency_rates')) {
            return new Collection();
        }

        return CurrencyRate::query()->orderBy('currency_code')->get();
    }

    public function updateRate(string $currencyCode, float $rateToPkr, float $spreadPercent): CurrencyRate
    {
        $code = strtoupper(trim($currencyCode));

        $rate = CurrencyRate::query()->updateOrCreate(
            ['currency_code' => $code],
            [
                'rate_to_pkr' => round($rateToPkr, 4),
                'spread_percent' => round($spreadPercent, 2),
                'source' => 'manual',
            ]
        );

        self::clearCache();

        return $rate;
    }

    /**
     * Fetch live FX rates against PKR and invert them to 1 FOREIGN UNIT -> PKR.
     *
     * @return array{updated: list<string>, rates: array<string, float>}
     */
    public function syncFromApi(): array
    {
        $response = Http::timeout(8)->get(self::SYNC_API_URL);

        if (! $response->successful()) {
            throw new RuntimeException('FX provider returned HTTP '.$response->status().'.');
        }

        $payload = $response->json();
        $apiRates = is_array($payload) && is_array($payload['rates'] ?? null) ? $payload['rates'] : null;

        if ($apiRates === null) {
            throw new RuntimeException('Unexpected FX API payload format.');
        }

        $trackedCodes = CurrencyRate::query()
            ->pluck('currency_code')
            ->map(fn ($c) => strtoupper((string) $c))
            ->all();

        $trackedCodes = array_values(array_unique(array_merge(['GBP', 'USD', 'AED', 'EUR'], $trackedCodes)));

        $now = now();
        $updated = [];
        $resultingRates = [];

        foreach ($trackedCodes as $code) {
            if ($code === 'PKR') {
                continue;
            }

            $unitsPerPkr = (float) ($apiRates[$code] ?? 0);
            if ($unitsPerPkr <= 0.0) {
                continue;
            }

            $pkrPerUnit = round(1.0 / $unitsPerPkr, 4);

            $existing = CurrencyRate::query()->where('currency_code', $code)->first();
            $spread = $existing ? (float) $existing->spread_percent : 0.0;

            CurrencyRate::query()->updateOrCreate(
                ['currency_code' => $code],
                [
                    'rate_to_pkr' => $pkrPerUnit,
                    'spread_percent' => $spread,
                    'source' => 'api',
                    'fetched_at' => $now,
                ]
            );

            $updated[] = $code;
            $resultingRates[$code] = round($pkrPerUnit * (1.0 + ($spread / 100.0)), 4);
        }

        self::clearCache();

        return [
            'updated' => $updated,
            'rates' => $resultingRates,
        ];
    }
}
