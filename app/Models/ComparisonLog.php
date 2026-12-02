<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Records canonical sorted head-to-head product comparison pairs viewed by non-bot shoppers.
 */
class ComparisonLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'slug_a',
        'slug_b',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
