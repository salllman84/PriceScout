<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Line-item snapshot for a DirectOrder preserving price/tier at checkout time.
 */
class DirectOrderItem extends Model
{
    protected $hidden = [
        'unit_cost_snapshot_pkr',
    ];

    protected $fillable = [
        'direct_order_id',
        'direct_product_id',
        'product_title_snapshot',
        'sku_snapshot',
        'quantity',
        'applied_tier_label',
        'unit_price_pkr',
        'unit_cost_snapshot_pkr',
        'line_total_pkr',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_pkr' => 'integer',
            'unit_cost_snapshot_pkr' => 'integer',
            'line_total_pkr' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(DirectOrder::class, 'direct_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DirectProduct::class, 'direct_product_id');
    }
}
