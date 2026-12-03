<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Represents a target online store (Pakistani or international).
 */
class Store extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'base_url',
        'currency',
        'logo_path',
        'affiliate_url_template',
        'cpc_rate_pkr',
        'is_verified_partner',
        'use_proxy',
        'shipping_summary',
        'warranty_summary',
        'partner_contact_email',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'cpc_rate_pkr' => 'decimal:2',
            'is_verified_partner' => 'boolean',
            'use_proxy' => 'boolean',
        ];
    }

    /**
     * Get the local asset URL for the store logo, if configured.
     */
    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset(ltrim($this->logo_path, '/'));
    }

    /**
     * Compute a concise 1–2 character monogram for fallback store badges.
     */
    public function monogram(): string
    {
        $words = preg_split('/[\s&.-]+/', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
        }

        return strtoupper(mb_substr((string) $this->name, 0, 2));
    }

    /**
     * Return consistent color classes for the store's fallback monogram pill.
     */
    public function monogramColorClasses(): string
    {
        return match ($this->slug) {
            'czone' => 'bg-sky-100 text-sky-700',
            'zah-computers' => 'bg-emerald-100 text-emerald-700',
            'junaidtech' => 'bg-amber-100 text-amber-800',
            'rb-tech-games' => 'bg-rose-100 text-rose-700',
            'overclockers-uk' => 'bg-indigo-100 text-indigo-700',
            'techarc' => 'bg-violet-100 text-violet-700',
            'eezepc' => 'bg-teal-100 text-teal-700',
            'xcessorieshub' => 'bg-fuchsia-100 text-fuchsia-700',
            'priceoye' => 'bg-blue-100 text-blue-700',
            'mega-pk' => 'bg-red-100 text-red-700',
            'paklap' => 'bg-cyan-100 text-cyan-700',
            'shophive' => 'bg-orange-100 text-orange-700',
            'pricescout-direct' => 'bg-indigo-600 text-white',
            default => 'bg-slate-200 text-slate-700',
        };
    }

    /**
     * Get the listings belonging to this store.
     */
    public function listings(): HasMany
    {
        return $this->hasMany(StoreListing::class);
    }

    /**
     * Get the scrape logs recorded for this store.
     */
    public function scrapeLogs(): HasMany
    {
        return $this->hasMany(ScrapeLog::class);
    }

    /**
     * Get the most recent scrape log recorded for this store.
     */
    public function latestScrapeLog(): HasOne
    {
        return $this->hasOne(ScrapeLog::class)->latestOfMany();
    }

    /**
     * Get the most recent failed scrape log recorded for this store.
     */
    public function latestFailedScrapeLog(): HasOne
    {
        return $this->hasOne(ScrapeLog::class)
            ->where('status', 'failed')
            ->latestOfMany();
    }

    /**
     * Get the most recent failed or partial scrape log recorded for this store.
     */
    public function latestProblemScrapeLog(): HasOne
    {
        return $this->hasOne(ScrapeLog::class)
            ->whereIn('status', ['failed', 'partial'])
            ->latestOfMany();
    }
}
