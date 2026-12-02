<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records the outcome and metrics of a store scraping run.
 */
class ScrapeLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'status',
        'items_found',
        'items_updated',
        'items_failed',
        'items_skipped',
        'error_details',
        'started_at',
        'finished_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items_found' => 'integer',
            'items_updated' => 'integer',
            'items_failed' => 'integer',
            'items_skipped' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Get the store associated with this scrape log.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
