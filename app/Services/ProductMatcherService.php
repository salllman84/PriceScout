<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StoreListing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Normalizes scraped listing titles, extracts canonical brands and model numbers,
 * and groups identical products across stores under canonical `products` rows.
 */
class ProductMatcherService
{
    /**
     * Ordered brand alias map (checked case-insensitively with word boundaries).
     * Multi-word aliases appear alongside canonical display names.
     *
     * @var array<string, string>
     */
    private const BRAND_ALIASES = [
        'attack shark' => 'Attack Shark',
        'audio-technica' => 'Audio-Technica',
        'cooler master' => 'Cooler Master',
        'endgame gear' => 'Endgame Gear',
        'kinera celest' => 'Kinera Celest',
        'royal kludge' => 'Royal Kludge',
        'turtle beach' => 'Turtle Beach',
        'be quiet!' => 'be quiet!',
        'be quiet' => 'be quiet!',
        'benq zowie' => 'BenQ Zowie',
        'a4 tech' => 'A4Tech',
        'a4tech' => 'A4Tech',
        'logitech' => 'Logitech',
        'steelseries' => 'SteelSeries',
        'beyerdynamic' => 'Beyerdynamic',
        'sennheiser' => 'Sennheiser',
        'thermaltake' => 'Thermaltake',
        'redragon' => 'Redragon',
        'hyperx' => 'HyperX',
        'corsair' => 'Corsair',
        'razer' => 'Razer',
        'bloody' => 'Bloody',
        'rapoo' => 'Rapoo',
        'fantech' => 'Fantech',
        'gravastar' => 'GravaStar',
        'glorious' => 'Glorious',
        'micropack' => 'Micropack',
        'tanchjim' => 'TANCHJIM',
        'x-raypad' => 'X-Raypad',
        'mountain' => 'Mountain',
        'lenovo' => 'Lenovo',
        'mchose' => 'MCHOSE',
        'genius' => 'Genius',
        'xiaomi' => 'Xiaomi',
        'fnatic' => 'Fnatic',
        'fractal' => 'Fractal',
        'gamiac' => 'GAMIAC',
        'ugreen' => 'UGREEN',
        'clipper' => 'CLIPPER',
        'ajazz' => 'AJAZZ',
        'jabra' => 'Jabra',
        'maono' => 'Maono',
        'ducky' => 'Ducky',
        'edifier' => 'Edifier',
        'keychron' => 'Keychron',
        'epomaker' => 'Epomaker',
        'tronsmart' => 'Tronsmart',
        'soundpeats' => 'SoundPEATS',
        'creative' => 'Creative',
        'gigabyte' => 'Gigabyte',
        'deepcool' => 'DeepCool',
        'marshall' => 'Marshall',
        'onikuma' => 'Onikuma',
        'meetion' => 'Meetion',
        'joyroom' => 'Joyroom',
        'easysmx' => 'EasySMX',
        'gamesir' => 'GameSir',
        'wooting' => 'Wooting',
        'ninjutso' => 'Ninjutso',
        'tp-link' => 'TP-Link',
        'vention' => 'Vention',
        'baseus' => 'Baseus',
        'elgato' => 'Elgato',
        'fifine' => 'Fifine',
        '8bitdo' => '8BitDo',
        'cougar' => 'Cougar',
        'pulsar' => 'Pulsar',
        'mcdodo' => 'Mcdodo',
        'haylou' => 'Haylou',
        'nothing' => 'Nothing',
        'zowie' => 'BenQ Zowie',
        'anker' => 'Anker',
        'orico' => 'Orico',
        'dareu' => 'Dareu',
        'marvo' => 'Marvo',
        'havit' => 'Havit',
        'delux' => 'Delux',
        'lamzu' => 'Lamzu',
        'ldnio' => 'LDNIO',
        'nzxt' => 'NZXT',
        'akko' => 'Akko',
        'boya' => 'Boya',
        'rode' => 'Rode',
        'wiwu' => 'WiWU',
        'asus' => 'ASUS',
        'aula' => 'Aula',
        'boost' => 'Boost',
        'dell' => 'Dell',
        'hoco' => 'HOCO',
        'ease' => 'Ease',
        'hyte' => 'HYTE',
        'sony' => 'Sony',
        'ocuk' => 'OcUK',
        'koss' => 'Koss',
        'pxn' => 'PXN',
        'vgn' => 'VGN',
        'xpg' => 'XPG',
        'cca' => 'CCA',
        'msi' => 'MSI',
        'jbl' => 'JBL',
        'atk' => 'ATK',
        'hp' => 'HP',
    ];

    /**
     * Noise words stripped from normalized_title while keeping brand, model,
     * and core product-category nouns intact.
     *
     * @var list<string>
     */
    private const TITLE_NOISE_WORDS = [
        'gaming', 'rgb', 'argb', 'led', 'backlit', 'backlighting', 'neon', 'illuminate', 'illuminated',
        'wired', 'wireless', 'corded', 'tri-mode', 'quad-mode', 'multi-mode', 'multi-device',
        'bluetooth', 'plug-and-play', 'usb-c', 'usb', 'type-c',
        'mechanical', 'optical', 'magnetic', 'membrane', 'hall-effect', 'analog', 'hot-swappable',
        'ergonomic', 'lightweight', 'ultralight', 'superlight', 'compact', 'portable', 'sleek',
        'silent', 'quietkey', 'comfortkey', 'comfortfit', 'v-track', 'smartkey', 'roundedge',
        'black', 'white', 'grey', 'gray', 'blue', 'red', 'pink', 'purple', 'silver', 'gold',
        'green', 'yellow', 'orange', 'beige', 'lavender', 'magenta', 'carbon', 'mercury',
        'sandstone', 'graphite', 'glacial', 'frost', 'ink', 'smoke', 'ocean', 'ash',
        'glossy', 'matte', 'dark', 'light', 'contour', 'contours', 'comics', 'comic',
        'version', 'edition', 'series', 'layout', 'design', 'technology', 'for', 'with', 'and',
        'lot', 'item', 'open', 'box', 'new', 'original',
    ];

    /**
     * Tokens that must never be mistaken for model numbers.
     *
     * @var list<string>
     */
    private const SPEC_TOKENS = [
        'RGB', 'ARGB', 'LED', 'LCD', 'TFT', 'OLED', 'ANC', 'DSP', 'ENC', 'THX', 'LDAC',
        'AAC', 'FPS', 'MMO', 'USB', 'USBC', 'HDMI', 'VGA', 'AUX', 'PC', 'MAC', 'PS4',
        'PS5', 'XBOX', 'IOS', 'LOT', 'ISO', 'ANSI', 'TKL', 'PBT', 'ABS', 'DIY', 'UK',
        'US', 'EU', 'DPI', 'CPI', 'HZ', 'KHZ', 'MAH', 'BT', 'HE', 'PRO', 'MAX', 'ULTRA',
        'PLUS', 'LITE', 'CORE', 'MINI', 'AIR', 'SE', 'XT', 'V2', 'V3', 'V4', 'GEN',
        'GEN2', '24G', '24GHZ', 'WIN10', 'WIN11', 'IPX4', '3IN1', '4IN1', '8IN1',
        'TYPEC', 'CHROMA', 'HYPERSPEED', 'LIGHTSYNC', 'LIGHTSPEED', 'SUPERLIGHT',
        'WIRELESS', 'WIRED', 'GAMING', 'OPTICAL', 'MECHANICAL', 'MAGNETIC', 'BLACK',
        'WHITE', 'GREY', 'GRAY', 'BLUE', 'RED', 'PINK', 'PURPLE', 'SILVER', 'GREEN',
        'KEYBOARD', 'MOUSE', 'HEADSET', 'HEADPHONE', 'HEADPHONES', 'EARPHONES',
        'EARBUDS', 'COMBO', 'KEYPAD', 'SWITCH', 'SWITCHES', 'KEYCAPS', 'DRIVER',
        'DRIVERS', 'BATTERY', 'POLLING', 'SENSOR', 'SURROUND', 'AUDIO', 'SOUND',
        'MICROPHONE', 'MIC', 'JACK', 'CABLE', 'DOCK', 'CHARGING', 'WATERPROOF',
        'MULTIMEDIA', 'TRI', 'MODE', 'QUAD', 'MULTI', 'HOT', 'SWAPPABLE', 'GASKET',
        'LOW', 'PROFILE', 'NEON', 'STEREO', 'OVER', 'EAR', 'ON', 'IN', 'DUAL', 'PLUG',
        'PLUGS', 'RIGHT', 'LEFT', 'HAND', 'USE', 'TRACKING', 'BUTTON', 'BUTTONS',
        'AMBIDEXTROUS', 'ADJUSTABLE', 'GESTURE', 'SILENT', 'CLICK', 'CLICKS', 'WHEEL',
        'SCROLL', 'SCROLLING', 'WIDER', 'FEET', 'TEFLON', 'CONFERENCE', 'NOISE',
        'CANCELLING', 'CANCELING', 'ADAPTIVE', 'TRUE', 'PREBUILT', 'CUSTOM', 'FULL',
        'SIZE', 'ONE', 'HANDED', 'RAPID', 'TRIGGER', 'ALUMINUM', 'ALUMINIUM', 'FIBER',
        'MAGNESIUM', 'ALLOY', 'EDITION', 'SERIES', 'LAYOUT', 'ENGLISH', 'SPANISH',
        'NUMPAD', 'NUMERIC', 'NUMBERPAD', 'COMPACT', 'SLEEK', 'DETACHABLE', 'FOLDABLE',
        'ROTATABLE', 'OMNIDIRECTIONAL', 'FLEXIBLE', 'VOLUME', 'KNOB', 'CONTROL',
        'CONTROLS', 'MUTE', 'INLINE', 'ADAPTER', 'EXTENSION', 'SPLITTER', 'STAND',
        'MAT', 'SURFACE', 'SKATES', 'DOTS', 'UNIVERSAL', 'COMPRESSED', 'DUSTER',
        'SMARTCARD', 'READER', 'CONNECTOR', 'BUSINESS', 'PROFESSIONAL', 'CERTIFIED',
        'OPTIMIZED', 'TEAMS', 'SKYPE', 'ESPORTS', 'ULTRA-LIGHTWEIGHT', 'LUBED',
        'PIECES', 'HIFIMAN', 'PLANAR', 'SPATIAL', 'ATMOS', 'DOLBY', 'HYBRID',
        'DYNAMIC', 'BONE', 'CONDUCTION', 'BALANCE', 'BALANCED', 'ARMATURE',
        'CAT5', 'CAT5E', 'CAT6', 'CAT6A', 'CAT7', 'CAT8', 'RJ45', 'RJ11',
        'UTP', 'STP', 'USB2', 'USB3', 'USB4', 'PD3', 'QC3', 'QC4', '1080P',
        '720P', '1440P', '2160P', '3MODE', '2MODE', '4MODE', '26AWG', '28AWG',
        '24AWG', '30AWG',
    ];

    /**
     * Allowed modifier tokens that distinguish product variants when appended to a model.
     *
     * @var list<string>
     */
    private const MODEL_MODIFIERS = [
        'PRO', 'MAX', 'ULTRA', 'PLUS', 'LITE', 'CORE', 'MINI', 'AIR',
        'HE', 'SE', 'XT', 'V2', 'V3', 'V4', 'II', 'III', 'DEX',
    ];

    /**
     * Named product line patterns for brands that use model names instead of alphanumeric SKUs.
     *
     * @var array<string, list<string>>
     */
    private const NAMED_MODEL_PATTERNS = [
        'Razer' => [
            '/\b((?:DeathAdder|Viper|Basilisk|BlackShark|BlackWidow|Huntsman|Barracuda|Kraken|Naga|Ornata|Cobra|Tartarus)\s+(?:(?:Essential|Pro|Mini|Lite|Chroma|Hyperspeed|V[2-9]|X|HE|TE|TKL)\b\s*)*)/i',
            '/\b(Pro\s+Click(?:\s+V\d+)?)\b/i',
        ],
        'SteelSeries' => [
            '/\b(Arctis\s+Nova\s+\d+[A-Z]?(?:\s+(?:Wireless|Wired))?(?:\s+Gen\s*\d+)?)\b/i',
            '/\b((?:Arctis|Apex\s+Pro|Apex|Rival|Aerox|Prime)(?:\s+[A-Z0-9]+){1,3})\b/i',
        ],
        'HyperX' => [
            '/\b(Cloud\s+(?:Alpha|Flight|Stinger|Revolver|II|III|I)(?:\s+(?:Core|S|2|3|Pro))*)\b/i',
            '/\b(Alloy\s+Origins(?:\s+\d{2})?%?(?:\s+Core)?)\b/i',
        ],
        'Glorious' => [
            '/\b(Model\s+[DO]-?(?:\s+Wireless)?)(?=\s|$|\()/i',
            '/\b(GMMK(?:\s+\d+)?(?:\s+PRO)?(?:\s+HE)?)\b/i',
        ],
        'ASUS' => [
            '/\b(ROG\s+(?:Azoth|Cetra|Delta|Gladius|Harpe|Keris|Kithara|Pelta|Spatha|Strix\s+(?:Scope|Morph))(?:\s+(?:III|IV|II|X|96|Open|Ace|Origin|Core|Pro|HE|Extreme))*)\b/i',
            '/\b(TUF\s+Gaming\s+[HK]\d+(?:\s+Gen\s*(?:II|2))?)\b/i',
        ],
        'GravaStar' => [
            '/\b(Mercury\s+[A-Z0-9]+(?:\s+(?:Air|Pro))?)\b/i',
        ],
        'Logitech' => [
            '/\b(G\s+Pro\s+X\s+Superlight(?:\s+\d+)?(?:\s+Dex)?)\b/i',
            '/\b(MX\s+(?:Master|Keys)(?:\s+\d+[A-Z]?|\s+S|\s+Mini)?)\b/i',
            '/\b(Brio\s+\d+)\b/i',
        ],
        '8BitDo' => [
            '/\b(Ultimate\s+(?:2C|3-?Mode|2(?:\s+Wireless)?|Bluetooth|C))\b/i',
            '/\b(Pro\s+\d+|SN30\s+Pro(?:\s*\+)?|M30)\b/i',
        ],
        'Sony' => [
            '/\b(INZONE\s+[A-Z0-9-]+(?:\s+II)?)\b/i',
        ],
        'JBL' => [
            '/\b(Tune\s+\d+[A-Z]*)\b/i',
        ],
        'Jabra' => [
            '/\b((?:Evolve|Speak)\s+\d+(?:\s+(?:MS|TE))?)\b/i',
        ],
        'Corsair' => [
            '/\b((?:Skiff|Vanguard\s+Air)\s+\d+)\b/i',
            '/\b(K\d+(?:\s+CORE)?(?:\s+TKL)?(?:\s+RGB\s+AIR)?)\b/i',
            '/\b(VOID\s+(?:(?:WIRELESS|WL)\s+)?(?:V2|2\.0)(?:\s+MAX)?)\b/i',
            '/\b((?:Nightsword|Sabre|Scimitar|Harpoon|Void)(?:\s+v\d+)?(?:\s+(?:Pro|Max|Elite|SE))?)\b/i',
        ],
    ];

    /**
     * Run matching across active store listings and return summary counts.
     *
     * @return array{
     *     processed: int,
     *     matched_by_model: int,
     *     standalone: int,
     *     total_products: int,
     *     multi_store_products: int
     * }
     */
    public function matchAll(bool $onlyUnmatched = false): array
    {
        $query = StoreListing::query()->where('is_active', true)->orderBy('id');

        if ($onlyUnmatched) {
            $query->whereNull('product_id');
        }

        $listings = $query->get();

        $matchedByModel = 0;
        $standalone = 0;

        DB::transaction(function () use ($listings, &$matchedByModel, &$standalone): void {
            foreach ($listings as $listing) {
                $isCanonicalGroup = $this->matchListing($listing);
                if ($isCanonicalGroup) {
                    $matchedByModel++;
                } else {
                    $standalone++;
                }
            }

            $this->pruneOrphanedProducts();
            $this->refreshCanonicalTitles();
        });

        $multiStoreProducts = Product::query()
            ->whereHas('listings', function ($q): void {
                $q->where('is_active', true);
            })
            ->with(['listings' => function ($q): void {
                $q->where('is_active', true)->select('id', 'product_id', 'store_id');
            }])
            ->get()
            ->filter(fn (Product $p): bool => $p->listings->pluck('store_id')->unique()->count() >= 2)
            ->count();

        return [
            'processed' => $listings->count(),
            'matched_by_model' => $matchedByModel,
            'standalone' => $standalone,
            'total_products' => Product::count(),
            'multi_store_products' => $multiStoreProducts,
        ];
    }

    /**
     * Match a single StoreListing to a canonical or standalone Product.
     * Returns true if grouped by brand + model_number, false if standalone fallback.
     */
    public function matchListing(StoreListing $listing): bool
    {
        $rawTitle = $listing->raw_title;
        $brand = $this->extractBrand($rawTitle);
        $modelNumber = $this->extractModelNumber($rawTitle, $brand);
        $normalizedTitle = $this->normalizeTitle($rawTitle);

        if ($brand !== null && $modelNumber !== null) {
            $product = Product::query()
                ->where('brand', $brand)
                ->where('model_number', $modelNumber)
                ->first();

            if ($product === null) {
                $product = Product::create([
                    'normalized_title' => $normalizedTitle,
                    'brand' => $brand,
                    'model_number' => $modelNumber,
                    'category' => $listing->category,
                    'image_url' => $listing->image_url,
                ]);
            } else {
                $updates = [];

                if ($product->image_url === null && $listing->image_url !== null) {
                    $updates['image_url'] = $listing->image_url;
                }

                if ($product->category === null && $listing->category !== null) {
                    $updates['category'] = $listing->category;
                }

                // Prefer a shorter, cleaner canonical title when multiple stores match.
                if (
                    $normalizedTitle !== ''
                    && strlen($normalizedTitle) < strlen($product->normalized_title)
                    && str_contains($normalizedTitle, strtolower($brand))
                ) {
                    $updates['normalized_title'] = $normalizedTitle;
                }

                if ($updates !== []) {
                    $product->update($updates);
                }
            }

            if ($listing->product_id !== $product->id) {
                $listing->update(['product_id' => $product->id]);
            }

            return true;
        }

        // Standalone fallback: keep unmatchable listings visible without duplicating on re-run.
        $existingProduct = $listing->product_id ? Product::find($listing->product_id) : null;

        if (
            $existingProduct !== null
            && $existingProduct->model_number === null
            && ! $existingProduct->listings()->where('id', '!=', $listing->id)->exists()
        ) {
            $existingProduct->update([
                'normalized_title' => $normalizedTitle,
                'brand' => $brand,
                'category' => $listing->category ?? $existingProduct->category,
                'image_url' => $existingProduct->image_url ?? $listing->image_url,
            ]);
        } else {
            $standaloneProduct = Product::create([
                'normalized_title' => $normalizedTitle,
                'brand' => $brand,
                'model_number' => null,
                'category' => $listing->category,
                'image_url' => $listing->image_url,
            ]);

            $listing->update(['product_id' => $standaloneProduct->id]);
        }

        return false;
    }

    /**
     * Clean noise words and punctuation from a raw title while preserving brand,
     * model number, and core product nouns for readable canonical display and search.
     */
    public function normalizeTitle(string $rawTitle): string
    {
        $title = $this->sanitizeTitle($rawTitle);
        $title = preg_replace('/\bA4\s+Tech\b/i', 'A4Tech', $title) ?? $title;

        // Remove parenthetical manufacturer SKUs and bracketed switch/lot tags.
        $title = preg_replace('/\((?:RZ|90|CH|CA|FD|GLO|PER|981|920|910)[^)]*\)/i', ' ', $title) ?? $title;
        $title = preg_replace('/\((?:lot\s*item|open\s*box|lot)\)/i', ' ', $title) ?? $title;
        $title = preg_replace('/\[[^\]]*\]/', ' ', $title) ?? $title;

        // Replace delimiters with spaces and lowercase using UTF-8-safe mb_strtolower.
        $title = mb_strtolower(preg_replace('/[|,;:\/\\\\–—]+/u', ' ', $title) ?? $title, 'UTF-8');

        $tokens = preg_split('/\s+/u', trim($title)) ?: [];
        $noiseLookup = array_flip(self::TITLE_NOISE_WORDS);
        $kept = [];

        foreach ($tokens as $token) {
            $trimmed = trim($token, ".-_()[]'\"");
            if ($trimmed === '') {
                continue;
            }

            if (isset($noiseLookup[$trimmed])) {
                continue;
            }

            // Deduplicate consecutive identical words (e.g. "aula aula f99").
            if ($kept !== [] && end($kept) === $trimmed) {
                continue;
            }

            $kept[] = $trimmed;
        }

        $normalized = implode(' ', $kept);

        return Str::limit($normalized !== '' ? $normalized : mb_strtolower(trim($rawTitle), 'UTF-8'), 500, '');
    }

    /**
     * Extract the canonical brand name from a raw product title.
     * Picks the earliest match in the title (breaking ties by longest alias).
     */
    public function extractBrand(string $rawTitle): ?string
    {
        $title = $this->sanitizeTitle($rawTitle);
        $bestPos = PHP_INT_MAX;
        $bestLen = 0;
        $bestBrand = null;

        foreach (self::BRAND_ALIASES as $alias => $canonical) {
            $pattern = '/(?<![A-Za-z0-9])'.preg_quote($alias, '/').'(?![A-Za-z0-9])/i';
            if (preg_match($pattern, $title, $match, PREG_OFFSET_CAPTURE) === 1) {
                $pos = $match[0][1];
                $len = strlen($alias);

                if ($pos < $bestPos || ($pos === $bestPos && $len > $bestLen)) {
                    $bestPos = $pos;
                    $bestLen = $len;
                    $bestBrand = $canonical;
                }
            }
        }

        return $bestBrand;
    }

    /**
     * Extract a normalized canonical model number from a raw title.
     * Returns null when no reliable model identifier can be found.
     */
    public function extractModelNumber(string $rawTitle, ?string $brand = null): ?string
    {
        // Do not group replacement parts/accessories (feet, skates, switch sets, keycaps)
        // under the main mouse/keyboard product model.
        if (preg_match('/\b(?:mouse\s+feet|skates|grip\s+tape|switch\s+set|keycap\s+set|for\s+model\s+[a-z0-9])\b/i', $rawTitle) === 1) {
            return null;
        }

        $clean = $this->prepareTitleForModelExtraction($rawTitle);

        // 1. Check named product lines first (e.g. Razer DeathAdder Essential, SteelSeries Arctis Nova 7).
        if ($brand !== null && isset(self::NAMED_MODEL_PATTERNS[$brand])) {
            foreach (self::NAMED_MODEL_PATTERNS[$brand] as $pattern) {
                if (preg_match($pattern, $clean, $match) === 1) {
                    return $this->normalizeModelToken($match[1], preserveSpaces: true);
                }
            }
        }

        // 2. Strip brand alias tokens so brand names containing digits (e.g. A4Tech) don't interfere.
        $withoutBrand = $this->stripBrandFromTitle($clean, $brand);

        // 3. Strip technical spec tokens (DPI, Hz, mAh, mm, Gbps, W, 1080p, 2.4GHz, etc.).
        $withoutSpecs = $this->stripTechnicalSpecs($withoutBrand);

        // 3b. For SKU-driven accessory brands (UGREEN, Baseus, Vention, Orico), prefer their 5-digit SKU code first.
        if (in_array($brand, ['UGREEN', 'Baseus', 'Vention', 'Orico'], true)) {
            if (preg_match('/\b(\d{5}[A-Z]?)\b/i', $withoutSpecs, $match) === 1) {
                return strtoupper($match[1]);
            }
        }

        // 4. Tokenize and find the primary alphanumeric model token (+ immediate variant modifiers).
        $tokens = preg_split('/[\s,;|\/()\[\]]+/', $withoutSpecs) ?: [];
        $specLookup = array_flip(self::SPEC_TOKENS);
        $modifierLookup = array_flip(self::MODEL_MODIFIERS);

        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $rawToken = trim($tokens[$i], ".-_'\"");
            if ($rawToken === '') {
                continue;
            }

            // Fix encoding glitches like "BM?2466" -> "BM-2466".
            $rawToken = str_replace('?', '-', $rawToken);
            $upper = strtoupper($rawToken);

            // Split fused suffixes like "X3PRO" or "L30PRO" into "X3" + "PRO" for consistent matching.
            $expanded = $this->splitFusedModifier($upper);
            $primary = $expanded[0];
            $fusedModifier = $expanded[1] ?? null;

            $compact = str_replace('-', '', $primary);

            if (isset($specLookup[$compact]) || isset($specLookup[$primary])) {
                continue;
            }

            if ($this->isValidAlphanumericModel($primary)) {
                $parts = [$compact];

                if ($fusedModifier !== null) {
                    $parts[] = $fusedModifier;
                }

                // Capture up to 2 immediate variant modifiers (e.g. "PRO", "V2", "MAX", "HE", "2").
                $lookahead = 0;
                for ($j = $i + 1; $j < $count && $lookahead < 2; $j++) {
                    $next = strtoupper(trim($tokens[$j], ".-_'\""));
                    if ($next === '') {
                        continue;
                    }

                    if (isset($modifierLookup[$next]) || ($parts !== [$compact] && in_array($next, ['2', '3'], true))) {
                        $parts[] = $next;
                        $lookahead++;
                    } else {
                        break;
                    }
                }

                return implode(' ', array_unique($parts));
            }
        }

        // 5. Fallback for numeric-only SKU brands (e.g. UGREEN 45792, 80701, 90855).
        if (in_array($brand, ['UGREEN', 'Rapoo'], true)) {
            if (preg_match('/\b(\d{4,5}[A-Z]?)\b/i', $withoutSpecs, $match) === 1) {
                return strtoupper($match[1]);
            }
        }

        return null;
    }

    /**
     * Sanitize encoding artifacts, HTML entities, and dash characters.
     */
    private function sanitizeTitle(string $rawTitle): string
    {
        $decoded = html_entity_decode($rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
        $decoded = str_replace(
            ["\u{FFFD}", "\u{2010}", "\u{2011}", "\u{2012}", "\u{2013}", "\u{2014}", "\u{2015}", "\u{2212}", "\xC2\xA0"],
            [' ', '-', '-', '-', ' - ', ' - ', ' - ', '-', ' '],
            $decoded
        );

        return trim(preg_replace('/\s+/u', ' ', $decoded) ?? $decoded);
    }

    /**
     * Prepare a title specifically for model extraction without discarding model-relevant words.
     */
    private function prepareTitleForModelExtraction(string $rawTitle): string
    {
        $title = $this->sanitizeTitle($rawTitle);
        $title = preg_replace('/\bA4\s+Tech\b/i', 'A4Tech', $title) ?? $title;

        // Strip parenthetical/trailing part SKUs (e.g. "(RZ01-03850100-R3M1)", "- 981-000588").
        $title = preg_replace('/\((?:RZ|90|CH|CA|FD|GLO|PER|981|920|910)[^)]*\)/i', ' ', $title) ?? $title;
        $title = preg_replace('/-\s*\d{3}-\d{5,6}\b/', ' ', $title) ?? $title;
        $title = preg_replace('/\[[^\]]*\]/', ' ', $title) ?? $title;
        $title = preg_replace('/\((?:lot\s*item|open\s*box|lot|[^)]*switch(?:es)?[^)]*)\)/i', ' ', $title) ?? $title;

        return $title;
    }

    /**
     * Strip the extracted brand name (and common aliases) from the title.
     */
    private function stripBrandFromTitle(string $title, ?string $brand): string
    {
        if ($brand === null) {
            return $title;
        }

        $result = preg_replace('/(?<![A-Za-z0-9])'.preg_quote($brand, '/').'(?![A-Za-z0-9])/i', ' ', $title) ?? $title;

        foreach (self::BRAND_ALIASES as $alias => $canonical) {
            if ($canonical === $brand) {
                $result = preg_replace('/(?<![A-Za-z0-9])'.preg_quote($alias, '/').'(?![A-Za-z0-9])/i', ' ', $result) ?? $result;
            }
        }

        return $result;
    }

    /**
     * Remove spec numbers and units so they are never extracted as model numbers.
     */
    private function stripTechnicalSpecs(string $title): string
    {
        $patterns = [
            '/\b\d[\d,]*\s*dpi\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:k?hz|mhz|ghz)\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:gbps|mbps|kbps)\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:watts?|w)\b/i',
            '/\b\d{3,4}p\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:v|amp|a|tb|gb|mb|fps|awg)\b/i',
            '/\b[1-9]\d?k(?:@\d+hz)?\b/i',
            '/\b\d+\s*mah\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:mm|cm|m|g|kg|ml|ft|ms)\b/i',
            '/\b\d+(?:-|\s*)hours?\b/i',
            '/\b\d+h\b/i',
            '/\b2\.4\s*g(?:hz)?\b/i',
            '/\b(?:bt|bluetooth)\s*\d(?:\.\d)?\b/i',
            '/\b\d\.\d\b/',
            '/\b(?:usb|pd|qc)\s*[234](?:\.\d)?\b/i',
            '/\bcat\s*[5678][ae]?\b/i',
            '/\b(?:paw|pmw)\s*\d{4}(?:max)?\b/i',
            '/\b\d{2,3}%\b/',
            '/\b\d{2,3}-?keys?\b/i',
            '/\b\d+\s*(?:pcs|pieces|million|buttons?|way|modes?|layers?|pin)\b/i',
            '/\b\d{1,2}-?(?:in-one|in-?\d{1,2}|mode)\b/i',
            '/\biso\s*\d+\b/i',
            '/\bt=[01]\b/i',
            '/\bJBLT\d+[A-Z]*\b/i',
        ];

        return preg_replace($patterns, ' ', $title) ?? $title;
    }

    /**
     * Split fused trailing modifiers like "X3PRO" -> ["X3", "PRO"].
     *
     * @return list<string>
     */
    private function splitFusedModifier(string $token): array
    {
        if (preg_match('/^([A-Z0-9-]*\d[A-Z0-9-]*?)(PRO|MAX|ULTRA)$/i', $token, $match) === 1) {
            return [$match[1], strtoupper($match[2])];
        }

        return [$token];
    }

    /**
     * Determine whether a token looks like a valid alphanumeric model code.
     */
    private function isValidAlphanumericModel(string $token): bool
    {
        $compact = str_replace('-', '', $token);

        if (strlen($compact) < 2 || strlen($compact) > 16) {
            return false;
        }

        $hasLetter = preg_match('/[A-Z]/', $compact) === 1;
        $hasDigit = preg_match('/\d/', $compact) === 1;

        if (! ($hasLetter && $hasDigit)) {
            return false;
        }

        // Exclude common non-model 2-char alphanumeric tokens like "3D", "2D", "V2", "V3", "V4".
        if (preg_match('/^(?:V[1-4]|[23]D)$/', $compact) === 1) {
            return false;
        }

        if (preg_match('/^[A-Z]\d$/', $compact) === 1) {
            // Allow short series models like K1, R1, R3, H3, H5, V9, X6.
            return preg_match('/^[FGHKMRVX]\d$/', $compact) === 1;
        }

        return true;
    }

    /**
     * Normalize a matched named model string into uppercase canonical form.
     */
    private function normalizeModelToken(string $model, bool $preserveSpaces = false): string
    {
        $upper = strtoupper(trim(preg_replace('/\s+/', ' ', $model) ?? $model));
        $upper = str_replace('%', '', $upper);

        // Normalize Corsair Void Wireless v2 / WL 2.0 variants to VOID V2 (preserving MAX).
        $upper = preg_replace('/^VOID\s+(?:(?:WIRELESS|WL)\s+)?(?:V2|2\.0)(\s+MAX)?$/', 'VOID V2$1', $upper) ?? $upper;

        // Normalize SteelSeries "ARCTIS NOVA 7 WIRELESS GEN 2" -> "ARCTIS NOVA 7 GEN 2"
        // only when "WIRELESS" sits between model and generation, keeping both consistent.
        $upper = preg_replace('/\s+WIRELESS(?=\s+GEN\s*\d+)/', '', $upper) ?? $upper;

        if (! $preserveSpaces) {
            $upper = str_replace('-', '', $upper);
        } else {
            // Remove hyphens in codes like KBD-H75 -> KBDH75 while keeping trailing "MODEL D-".
            $upper = preg_replace('/(?<=[A-Z0-9])-(?=[A-Z0-9])/', '', $upper) ?? $upper;
        }

        return trim($upper);
    }

    /**
     * Remove any `products` rows that no longer have any associated `store_listings`.
     */
    private function pruneOrphanedProducts(): void
    {
        Product::query()->whereDoesntHave('listings')->delete();
    }

    /**
     * Ensure each canonical product's normalized_title reflects its cleanest active listing title.
     */
    private function refreshCanonicalTitles(): void
    {
        Product::query()
            ->whereNotNull('model_number')
            ->with(['listings' => function ($q): void {
                $q->where('is_active', true)->select('id', 'product_id', 'raw_title', 'category');
            }])
            ->chunkById(100, function ($products): void {
                foreach ($products as $product) {
                    $updates = [];

                    $candidates = $product->listings
                        ->map(fn (StoreListing $l): string => $this->normalizeTitle($l->raw_title))
                        ->filter(fn (string $t): bool => $t !== '');

                    if ($candidates->isNotEmpty()) {
                        $brandLower = mb_strtolower((string) $product->brand, 'UTF-8');
                        $preferred = $candidates->filter(
                            fn (string $t): bool => $brandLower !== '' && str_contains($t, $brandLower)
                        );

                        $best = ($preferred->isNotEmpty() ? $preferred : $candidates)
                            ->sortBy(fn (string $t): int => strlen($t))
                            ->first();

                        if ($best !== null && $best !== $product->normalized_title) {
                            $updates['normalized_title'] = $best;
                        }
                    }

                    $bestCategory = $product->listings
                        ->pluck('category')
                        ->filter()
                        ->countBy()
                        ->sortDesc()
                        ->keys()
                        ->first();

                    if ($bestCategory !== null && $bestCategory !== $product->category) {
                        $updates['category'] = $bestCategory;
                    }

                    if ($updates !== []) {
                        $product->update($updates);
                    }
                }
            });
    }
}
