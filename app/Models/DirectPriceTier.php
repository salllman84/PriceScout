<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quantity-tiered wholesale pricing band for a DirectProduct SKU.
 */
class DirectPriceTier extends Model
{
    protected $fillable = [
        'direct_product_id',
        'min_qty',
        'max_qty',
        'unit_price_pkr',
        'pack_label',
    ];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'max_qty' => 'integer',
            'unit_price_pkr' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DirectProduct::class, 'direct_product_id');
    }
}
