<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configured FX exchange rate converting foreign currency unit amounts into PKR.
 */
class CurrencyRate extends Model
{
    protected $fillable = [
        'currency_code',
        'rate_to_pkr',
        'spread_percent',
        'source',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'rate_to_pkr' => 'float',
            'spread_percent' => 'float',
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * Effective PKR conversion multiplier including any buffer spread percentage.
     */
    public function effectiveRate(): float
    {
        return round((float) $this->rate_to_pkr * (1.0 + ((float) $this->spread_percent / 100.0)), 4);
    }
}
