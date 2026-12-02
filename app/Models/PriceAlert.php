<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Zero-account shopper price drop alert tied to email + signed unsubscribe token.
 */
class PriceAlert extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_TRIGGERED = 'triggered';

    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    protected $fillable = [
        'product_id',
        'email',
        'target_price_pkr',
        'unsubscribe_token',
        'status',
        'triggered_at',
        'triggered_price_pkr',
    ];

    protected function casts(): array
    {
        return [
            'target_price_pkr' => 'integer',
            'triggered_price_pkr' => 'integer',
            'triggered_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Mask local-part characters for privacy in Admin monitoring views (e.g. sa***@gmail.com).
     */
    public function maskedEmail(): string
    {
        $parts = explode('@', (string) $this->email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $domain = $parts[1];
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local, 'UTF-8')), 'UTF-8');

        return $prefix.'***@'.$domain;
    }
}
