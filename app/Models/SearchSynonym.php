<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Search synonym or typo correction expanding shopper queries transparently.
 */
class SearchSynonym extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'term',
        'replacement',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
