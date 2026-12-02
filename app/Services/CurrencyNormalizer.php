<?php

namespace App\Services;

use App\Domain\Currency\CurrencyRateService;
use InvalidArgumentException;
use Throwable;

/**
 * Converts store listing prices from their native currency into PKR
 * using cached DB FX rates (with spread buffer) and config/currency.php fallback.
 */
class CurrencyNormalizer
{
    public function __construct(
        private readonly ?CurrencyRateService $rateService = null,
    ) {}

    /**
     * Normalize an amount from the given currency code into PKR.
     */
    public function normalize(float $amount, string $currency): float
    {
        $currency = strtoupper(trim($currency));
        $rates = $this->resolveRates();

        if (! array_key_exists($currency, $rates)) {
            throw new InvalidArgumentException("Unsupported currency code: {$currency}");
        }

        return round($amount * (float) $rates[$currency], 2);
    }

    /**
     * @return array<string, float>
     */
    private function resolveRates(): array
    {
        try {
            $service = $this->rateService ?? app(CurrencyRateService::class);

            return $service->getEffectiveRates();
        } catch (Throwable) {
            return (array) config('currency.rates', ['PKR' => 1.0, 'GBP' => 350.0]);
        }
    }
}
