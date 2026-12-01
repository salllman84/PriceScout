<?php

namespace App\Services;

/**
 * Parses natural-language search queries to extract structured budget limits
 * (e.g. "under 5000", "under 5k", "between 3000 and 8000") and singular/plural
 * category intent without breaking regular product searches.
 */
class SearchQueryParser
{
    /**
     * Pure category noun aliases ordered longest-first to avoid partial collisions
     * (e.g. "mouse pad" matches mousepads before "mouse" matches mice).
     *
     * @var array<string, string>
     */
    private const CATEGORY_NOUNS = [
        'graphics cards' => 'gpus',
        'graphics card' => 'gpus',
        'power supplies' => 'psus',
        'power supply' => 'psus',
        'laptop accessories' => 'laptop-accessories',
        'mobile accessories' => 'mobile-accessories',
        'power banks' => 'mobile-accessories',
        'power bank' => 'mobile-accessories',
        'cpu coolers' => 'coolers',
        'cpu cooler' => 'coolers',
        'pc casings' => 'cases',
        'pc casing' => 'cases',
        'pc cases' => 'cases',
        'pc case' => 'cases',
        'motherboards' => 'motherboards',
        'motherboard' => 'motherboards',
        'smartphones' => 'mobiles',
        'smartphone' => 'mobiles',
        'processors' => 'cpus',
        'processor' => 'cpus',
        'mouse pads' => 'mousepads',
        'mouse pad' => 'mousepads',
        'mouse mats' => 'mousepads',
        'mouse mat' => 'mousepads',
        'desk mat' => 'mousepads',
        'microphones' => 'microphones',
        'microphone' => 'microphones',
        'controllers' => 'controllers',
        'controller' => 'controllers',
        'headphones' => 'headsets',
        'headphone' => 'headsets',
        'earphones' => 'headsets',
        'earphone' => 'headsets',
        'mousepads' => 'mousepads',
        'mousepad' => 'mousepads',
        'keyboards' => 'keyboards',
        'keyboard' => 'keyboards',
        'notebooks' => 'laptops',
        'notebook' => 'laptops',
        'monitors' => 'monitors',
        'monitor' => 'monitors',
        'headsets' => 'headsets',
        'headset' => 'headsets',
        'earbuds' => 'headsets',
        'earbud' => 'headsets',
        'gamepads' => 'controllers',
        'gamepad' => 'controllers',
        'speakers' => 'speakers',
        'speaker' => 'speakers',
        'webcams' => 'webcams',
        'webcam' => 'webcams',
        'laptops' => 'laptops',
        'laptop' => 'laptops',
        'mobiles' => 'mobiles',
        'mobile' => 'mobiles',
        'tablets' => 'tablets',
        'tablet' => 'tablets',
        'chargers' => 'mobile-accessories',
        'charger' => 'mobile-accessories',
        'coolers' => 'coolers',
        'cooler' => 'coolers',
        'casings' => 'cases',
        'casing' => 'cases',
        'adapters' => 'cables-hubs',
        'adapter' => 'cables-hubs',
        'cables' => 'cables-hubs',
        'cable' => 'cables-hubs',
        'mouse' => 'mice',
        'mice' => 'mice',
        'cpus' => 'cpus',
        'cpu' => 'cpus',
        'gpus' => 'gpus',
        'gpu' => 'gpus',
        'psus' => 'psus',
        'psu' => 'psus',
        'ssds' => 'ssds',
        'ssd' => 'ssds',
        'hubs' => 'cables-hubs',
        'hub' => 'cables-hubs',
        'mics' => 'microphones',
        'mic' => 'microphones',
    ];

    /**
     * Parse a raw query string into keywords, optional category slug, and PKR budget bounds.
     *
     * @return array{
     *     keywords: string,
     *     query_without_budget: string,
     *     category: ?string,
     *     min_price: ?float,
     *     max_price: ?float,
     *     budget_label: ?string,
     *     had_budget_phrase: bool,
     *     had_category_phrase: bool
     * }
     */
    public function parse(string $rawQuery): array
    {
        $working = trim(preg_replace('/\s+/u', ' ', $rawQuery) ?? $rawQuery);
        $minPrice = null;
        $maxPrice = null;
        $hadBudgetPhrase = false;

        // 1. Extract "between X and Y" / "from X to Y" ranges first.
        $rangePattern = '/\b(?:between|from)\s+(?:rs\.?|pkr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(k)?\s+(?:and|to|-)\s+(?:rs\.?|pkr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(k)?\b/i';
        if (preg_match($rangePattern, $working, $m) === 1) {
            $low = $this->toAmount($m[1], $m[2] ?? '');
            $high = $this->toAmount($m[3], $m[4] ?? '');
            if ($low > 0 && $high > 0) {
                $minPrice = min($low, $high);
                $maxPrice = max($low, $high);
                $hadBudgetPhrase = true;
                $working = trim(str_replace($m[0], ' ', $working));
            }
        }

        // 2. Extract upper bound phrases ("under 5000", "below 3k", "less than Rs. 2,500", "<= 5000").
        $maxPatterns = [
            '/\b(?:under|below|less\s+than|up\s+to|upto|max(?:imum)?|within|budget)\s+(?:of\s+)?(?:rs\.?|pkr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(k)?\b/i',
            '/(?:<=|<)\s*(?:rs\.?|pkr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(k)?\b/i',
        ];

        foreach ($maxPatterns as $pattern) {
            if ($maxPrice === null && preg_match($pattern, $working, $m) === 1) {
                $parsed = $this->toAmount($m[1], $m[2] ?? '');
                if ($parsed > 0) {
                    $maxPrice = $parsed;
                    $hadBudgetPhrase = true;
                    $working = trim(str_replace($m[0], ' ', $working));
                }
            }
        }

        // 3. Extract lower bound phrases ("above 3000", "over 5k", "more than 2000", ">= 3000").
        $minPatterns = [
            '/\b(?:above|over|more\s+than|greater\s+than|min(?:imum)?|at\s+least)\s+(?:rs\.?|pkr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(k)?\b/i',
            '/(?:>=|>)\s*(?:rs\.?|pkr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(k)?\b/i',
        ];

        foreach ($minPatterns as $pattern) {
            if ($minPrice === null && preg_match($pattern, $working, $m) === 1) {
                $parsed = $this->toAmount($m[1], $m[2] ?? '');
                if ($parsed > 0) {
                    $minPrice = $parsed;
                    $hadBudgetPhrase = true;
                    $working = trim(str_replace($m[0], ' ', $working));
                }
            }
        }

        $queryWithoutBudget = $this->cleanSpacing($working);

        // 4. Detect singular/plural category intent when exactly one category noun is present.
        [$category, $keywords] = $this->extractSingleCategory($queryWithoutBudget);

        return [
            'keywords' => $keywords,
            'query_without_budget' => $queryWithoutBudget,
            'category' => $category,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'budget_label' => $this->formatBudgetLabel($minPrice, $maxPrice),
            'had_budget_phrase' => $hadBudgetPhrase,
            'had_category_phrase' => $category !== null,
        ];
    }

    /**
     * Format a human-readable budget label from min/max bounds.
     */
    public function formatBudgetLabel(?float $minPrice, ?float $maxPrice): ?string
    {
        if ($minPrice !== null && $maxPrice !== null) {
            return 'Rs. '.number_format($minPrice, 0).' – Rs. '.number_format($maxPrice, 0);
        }

        if ($maxPrice !== null) {
            return 'Under Rs. '.number_format($maxPrice, 0);
        }

        if ($minPrice !== null) {
            return 'Rs. '.number_format($minPrice, 0).'+';
        }

        return null;
    }

    /**
     * Convert a numeric token and optional "k" multiplier into a float PKR amount.
     */
    private function toAmount(string $number, string $suffix): float
    {
        $value = (float) str_replace(',', '', $number);
        if (strtolower($suffix) === 'k') {
            $value *= 1000;
        }

        return round($value, 2);
    }

    /**
     * Detect if the remaining query contains a single unambiguous category noun
     * (e.g. "headset" -> headsets, "mouse" -> mice), leaving modifiers like brand intact.
     *
     * @return array{0: ?string, 1: string}
     */
    private function extractSingleCategory(string $text): array
    {
        if ($text === '') {
            return [null, ''];
        }

        $matchedCategories = [];
        $matchedPhrases = [];
        $scan = $text;

        foreach (self::CATEGORY_NOUNS as $noun => $slug) {
            $pattern = '/\b'.preg_quote($noun, '/').'\b/i';
            if (preg_match($pattern, $scan, $m) === 1) {
                $matchedCategories[$slug] = true;
                $matchedPhrases[] = $m[0];
                $scan = preg_replace($pattern, ' ', $scan) ?? $scan;
            }
        }

        // Only auto-scope to a category when exactly one category intent was detected
        // (so multi-category queries like "keyboard mouse combo" stay full keyword searches).
        if (count($matchedCategories) === 1) {
            $slug = array_key_first($matchedCategories);
            $remaining = $this->cleanSpacing($scan);

            return [$slug, $remaining];
        }

        return [null, $text];
    }

    /**
     * Collapse excess whitespace and stray punctuation left after phrase removal.
     */
    private function cleanSpacing(string $text): string
    {
        $cleaned = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($cleaned, " \t\n\r\0\x0B,-–—");
    }
}
