<?php

namespace App\Domain\Search;

use App\Models\SearchSynonym;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Caches active search synonyms/typo corrections and transparently expands
 * public shopper queries prior to budget & category parsing.
 */
class SearchSynonymService
{
    public const CACHE_KEY = 'pricescout:search_synonyms';

    public const CACHE_TTL_MINUTES = 30;

    /**
     * Load active synonyms sorted longest-term-first to avoid partial phrase overlaps.
     *
     * @return array<string, string>
     */
    public function activeMap(): array
    {
        try {
            return Cache::remember(
                self::CACHE_KEY,
                now()->addMinutes(self::CACHE_TTL_MINUTES),
                function (): array {
                    $rows = SearchSynonym::query()
                        ->where('is_active', true)
                        ->get(['term', 'replacement']);

                    $map = [];
                    foreach ($rows as $row) {
                        $term = trim((string) $row->term);
                        $replacement = trim((string) $row->replacement);
                        if ($term !== '' && $replacement !== '') {
                            $map[mb_strtolower($term, 'UTF-8')] = $replacement;
                        }
                    }

                    uksort($map, fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));

                    return $map;
                }
            );
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Rewrite any matching active synonym phrases in a raw query string.
     */
    public function expand(string $query): string
    {
        $working = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
        if ($working === '') {
            return '';
        }

        $synonyms = $this->activeMap();
        if ($synonyms === []) {
            return $working;
        }

        foreach ($synonyms as $term => $replacement) {
            $pattern = '/(?<!\pL|\pN)'.preg_quote($term, '/').'(?!\pL|\pN)/iu';
            $working = preg_replace($pattern, $replacement, $working) ?? $working;
        }

        return trim(preg_replace('/\s+/u', ' ', $working) ?? $working);
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
