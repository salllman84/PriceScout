<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configurable guardrail filtering mis-categorized accessories and unrealistically low prices.
 */
class CatalogQuarantineRule extends Model
{
    public const RULE_MIN_PRICE_PKR = 'min_price_pkr';

    public const RULE_BLOCKED_KEYWORD = 'blocked_keyword';

    /**
     * @var array<string, string>
     */
    public const RULE_TYPES = [
        self::RULE_MIN_PRICE_PKR => 'Minimum Price Threshold (PKR)',
        self::RULE_BLOCKED_KEYWORD => 'Blocked Keyword in Title',
    ];

    protected $fillable = [
        'department_slug',
        'category_slug',
        'rule_type',
        'rule_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
