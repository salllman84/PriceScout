<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Logs public shopper search queries and result counts for demand intelligence.
 */
class SearchLog extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'query',
        'normalized_query',
        'results_count',
        'department_slug',
        'budget_max',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'results_count' => 'integer',
            'budget_max' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
