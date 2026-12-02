<?php

namespace App\Domain\Catalog;

use App\Models\BrandAlias;
use App\Models\CatalogQuarantineRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Caches dynamic brand alias normalizations and spam/accessory quarantine rules
 * into a single cached bundle (2 DB queries per 30m TTL; zero queries during scraping loops).
 */
class CatalogGuardrailService
{
    public const CACHE_KEY = 'pricescout:catalog_guardrails';

    public const CACHE_TTL_MINUTES = 30;

    /**
     * In-process memoized bundle so match/scrape loops over thousands of items
     * never re-query the database cache table repeatedly.
     *
     * @var array<string, mixed>|null
     */
    private ?array $memoryCache = null;

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);

        if (app()->bound(self::class)) {
            app(self::class)->resetMemoryCache();
        }
    }

    public function resetMemoryCache(): void
    {
        $this->memoryCache = null;
    }

    /**
     * Load cached aliases and quarantine rules cleanly with graceful fallback.
     *
     * @return array{
     *     aliases: array<string, string>,
     *     rules: list<array{department_slug: string|null, category_slug: string|null, rule_type: string, rule_value: string}>
     * }
     */
    public function getGuardrails(): array
    {
        if ($this->memoryCache !== null) {
            return $this->memoryCache;
        }

        $empty = ['aliases' => [], 'rules' => []];

        try {
            $loaded = Cache::remember(self::CACHE_KEY, now()->addMinutes(self::CACHE_TTL_MINUTES), function () use ($empty): array {
                if (! Schema::hasTable('brand_aliases') || ! Schema::hasTable('catalog_quarantine_rules')) {
                    return $empty;
                }

                $aliases = [];
                $aliasRows = BrandAlias::query()
                    ->where('is_active', true)
                    ->get(['alias', 'canonical_brand']);

                foreach ($aliasRows as $row) {
                    $key = mb_strtolower(trim((string) $row->alias), 'UTF-8');
                    $canonical = trim((string) $row->canonical_brand);
                    if ($key !== '' && $canonical !== '') {
                        $aliases[$key] = $canonical;
                    }
                }

                // Longer aliases first so multi-word entries beat short prefixes.
                uksort($aliases, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

                $rules = CatalogQuarantineRule::query()
                    ->where('is_active', true)
                    ->get(['department_slug', 'category_slug', 'rule_type', 'rule_value'])
                    ->map(fn (CatalogQuarantineRule $r): array => [
                        'department_slug' => $r->department_slug ?: null,
                        'category_slug' => $r->category_slug ?: null,
                        'rule_type' => (string) $r->rule_type,
                        'rule_value' => (string) $r->rule_value,
                    ])
                    ->values()
                    ->all();

                return [
                    'aliases' => $aliases,
                    'rules' => $rules,
                ];
            });

            $this->memoryCache = $loaded;

            return $loaded;
        } catch (Throwable) {
            return $empty;
        }
    }

    /**
     * Map a raw or extracted brand string through active DB aliases (case-insensitive).
     */
    public function normalizeBrand(?string $brand): ?string
    {
        if ($brand === null) {
            return null;
        }

        $trimmed = trim($brand);
        if ($trimmed === '') {
            return null;
        }

        $aliases = $this->getGuardrails()['aliases'];
        $key = mb_strtolower($trimmed, 'UTF-8');

        return $aliases[$key] ?? $trimmed;
    }

    /**
     * Find earliest/longest active DB brand alias inside a raw product title.
     *
     * @return array{brand: string, position: int, length: int}|null
     */
    public function detectAliasMatchInTitle(string $cleanTitle): ?array
    {
        $aliases = $this->getGuardrails()['aliases'];
        $bestPos = PHP_INT_MAX;
        $bestLen = 0;
        $bestCanonical = null;

        foreach ($aliases as $alias => $canonical) {
            $pattern = '/(?<![A-Za-z0-9])'.preg_quote($alias, '/').'(?![A-Za-z0-9])/i';
            if (preg_match($pattern, $cleanTitle, $match, PREG_OFFSET_CAPTURE) === 1) {
                $pos = (int) $match[0][1];
                $len = strlen($alias);

                if ($pos < $bestPos || ($pos === $bestPos && $len > $bestLen)) {
                    $bestPos = $pos;
                    $bestLen = $len;
                    $bestCanonical = $canonical;
                }
            }
        }

        if ($bestCanonical === null) {
            return null;
        }

        return [
            'brand' => $bestCanonical,
            'position' => $bestPos,
            'length' => $bestLen,
        ];
    }

    /**
     * Return a human-readable quarantine reason when an item violates an active rule, or null if allowed.
     */
    public function shouldQuarantine(string $title, ?string $categorySlug, float $pricePkr): ?string
    {
        $guardrails = $this->getGuardrails();
        $rules = $guardrails['rules'];

        if ($rules === []) {
            return null;
        }

        $normalizedCat = $categorySlug !== null ? strtolower(trim($categorySlug)) : null;
        $departmentSlug = null;

        if ($normalizedCat !== null && $normalizedCat !== '') {
            $departmentSlug = config("categories.items.{$normalizedCat}.department");
            if ($departmentSlug === null && array_key_exists($normalizedCat, (array) config('categories.departments', []))) {
                $departmentSlug = $normalizedCat;
            }
        }

        foreach ($rules as $rule) {
            if ($rule['department_slug'] !== null && $rule['department_slug'] !== $departmentSlug) {
                continue;
            }

            if ($rule['category_slug'] !== null && $rule['category_slug'] !== $normalizedCat) {
                continue;
            }

            if ($rule['rule_type'] === CatalogQuarantineRule::RULE_MIN_PRICE_PKR) {
                $minPrice = (float) $rule['rule_value'];
                if ($minPrice > 0.0 && $pricePkr > 0.0 && $pricePkr < $minPrice) {
                    return 'Price Rs. '.number_format($pricePkr, 0).' is below minimum threshold Rs. '.number_format($minPrice, 0);
                }
            }

            if ($rule['rule_type'] === CatalogQuarantineRule::RULE_BLOCKED_KEYWORD) {
                $keyword = trim((string) $rule['rule_value']);
                if ($keyword !== '' && preg_match('/(?<![A-Za-z0-9])'.preg_quote($keyword, '/').'(?![A-Za-z0-9])/i', $title) === 1) {
                    return "Matched quarantined keyword \"{$keyword}\"";
                }
            }
        }

        return null;
    }
}
