<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents an individual store's product listing with native and PKR-normalized pricing.
 */
class StoreListing extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'product_id',
        'raw_title',
        'category',
        'department',
        'variant_key',
        'pta_status',
        'original_price',
        'currency',
        'normalized_price_pkr',
        'product_url',
        'custom_affiliate_url',
        'image_url',
        'is_active',
        'match_locked',
        'outbound_clicks',
        'last_scraped_at',
    ];

    protected $attributes = [
        'is_active' => true,
        'match_locked' => false,
        'outbound_clicks' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_price' => 'decimal:2',
            'normalized_price_pkr' => 'decimal:2',
            'is_active' => 'boolean',
            'match_locked' => 'boolean',
            'outbound_clicks' => 'integer',
            'last_scraped_at' => 'datetime',
        ];
    }

    /**
     * Get the store that owns this listing.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Get the canonical product this listing is grouped under, if matched.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get historical price & stock snapshots recorded for this listing.
     */
    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    /**
     * Format the listing's native price with its currency symbol.
     */
    public function formattedOriginalPrice(): string
    {
        $amount = (float) $this->original_price;
        $currency = strtoupper((string) $this->currency);

        return match ($currency) {
            'PKR' => 'Rs. '.number_format($amount, 0),
            'GBP' => '£'.number_format($amount, 2),
            'USD' => '$'.number_format($amount, 2),
            'EUR' => '€'.number_format($amount, 2),
            default => $currency.' '.number_format($amount, 2),
        };
    }

    /**
     * Format the PKR-normalized price for consistent cross-store comparison.
     */
    public function formattedNormalizedPricePkr(): string
    {
        return 'Rs. '.number_format((float) $this->normalized_price_pkr, 0);
    }
}
