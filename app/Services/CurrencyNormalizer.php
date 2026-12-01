<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Converts store listing prices from their native currency into PKR
 * using the manually configured rates in config/currency.php.
 */
class CurrencyNormalizer
{
    /**
     * Normalize an amount from the given currency code into PKR.
     */
    public function normalize(float $amount, string $currency): float
    {
        $currency = strtoupper(trim($currency));
        $rates = config('currency.rates', []);

        if (! array_key_exists($currency, $rates)) {
            throw new InvalidArgumentException("Unsupported currency code: {$currency}");
        }

        return round($amount * (float) $rates[$currency], 2);
    }
}
