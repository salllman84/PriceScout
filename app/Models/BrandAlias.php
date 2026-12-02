<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Dynamic alias mapping store-specific sub-brands/variants to canonical catalog brands.
 */
class BrandAlias extends Model
{
    protected $fillable = [
        'alias',
        'canonical_brand',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
