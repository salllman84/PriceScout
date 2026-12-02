<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Represents a canonical consumer tech product grouped by brand, model, variant, and PTA status.
 */
class Product extends Model
{
    /**
     * Ensure every created product automatically receives a unique URL slug if omitted.
     */
    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (($product->department === null || $product->department === '') && $product->category !== null) {
                $mappedDepartment = config("categories.items.{$product->category}.department");
                if (is_string($mappedDepartment) && $mappedDepartment !== '') {
                    $product->department = $mappedDepartment;
                }
            }

            if ($product->slug !== null && $product->slug !== '') {
                return;
            }

            $base = trim(implode(' ', array_filter([
                $product->brand,
                $product->model_number,
                $product->variant_key,
                $product->pta_status ? str_replace('_', ' ', $product->pta_status) : null,
            ])));

            $slug = trim(Str::slug(Str::limit($base !== '' ? $base : $product->normalized_title, 120, '')), '-');
            $slug = $slug !== '' ? $slug : 'product';
            $candidate = $slug;
            $suffix = 2;

            while (static::query()->where('slug', $candidate)->exists()) {
                $candidate = Str::limit($slug, 240, '').'-'.$suffix;
                $suffix++;
            }

            $product->slug = $candidate;
        });
    }
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'normalized_title',
        'brand',
        'model_number',
        'variant_key',
        'pta_status',
        'category',
        'department',
        'is_featured',
        'sponsored_starts_at',
        'sponsored_ends_at',
        'sponsored_priority',
        'image_url',
        'current_min_price_pkr',
        'previous_min_price_pkr',
        'price_dropped_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'sponsored_starts_at' => 'datetime',
            'sponsored_ends_at' => 'datetime',
            'sponsored_priority' => 'integer',
            'current_min_price_pkr' => 'float',
            'previous_min_price_pkr' => 'float',
            'price_dropped_at' => 'datetime',
        ];
    }

    /**
     * Scope products currently within an active sponsored schedule window.
     */
    public function scopeCurrentlySponsored(Builder $query, ?Carbon $at = null): Builder
    {
        $now = $at ?? now();

        return $query->where('products.is_featured', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('products.sponsored_starts_at')
                    ->orWhere('products.sponsored_starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('products.sponsored_ends_at')
                    ->orWhere('products.sponsored_ends_at', '>=', $now);
            });
    }

    /**
     * Check whether this product's sponsored placement is currently live.
     */
    public function isCurrentlySponsored(?Carbon $at = null): bool
    {
        if (! (bool) $this->is_featured) {
            return false;
        }

        $now = $at ?? now();

        if ($this->sponsored_starts_at !== null && $this->sponsored_starts_at->gt($now)) {
            return false;
        }

        if ($this->sponsored_ends_at !== null && $this->sponsored_ends_at->lt($now)) {
            return false;
        }

        return true;
    }

    /**
     * Get all store listings grouped under this canonical product.
     */
    public function listings(): HasMany
    {
        return $this->hasMany(StoreListing::class);
    }

    /**
     * Get historical PKR price snapshots recorded for this canonical product.
     */
    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    /**
     * Get old merged slugs that permanently 301-redirect to this product.
     */
    public function redirects(): HasMany
    {
        return $this->hasMany(ProductRedirect::class, 'target_product_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(PriceAlert::class);
    }

    /**
     * Format a clean, human-readable display title from normalized_title,
     * preserving brand and model casing.
     */
    public function displayTitle(): string
    {
        $title = trim($this->normalized_title);
        if ($title === '') {
            return trim(($this->brand ?? '').' '.($this->model_number ?? ''));
        }

        $acronyms = [
            'a4tech' => 'A4Tech',
            'asus' => 'ASUS',
            'mchose' => 'MCHOSE',
            'ajazz' => 'AJAZZ',
            'ugreen' => 'UGREEN',
            'jbl' => 'JBL',
            'msi' => 'MSI',
            'hp' => 'HP',
            'hyte' => 'HYTE',
            'hoco' => 'HOCO',
            'ocuk' => 'OcUK',
            'cca' => 'CCA',
            'atk' => 'ATK',
            'tanchjim' => 'TANCHJIM',
            'gamiac' => 'GAMIAC',
            'clipper' => 'CLIPPER',
            'hyperx' => 'HyperX',
            'steelseries' => 'SteelSeries',
            'gravastar' => 'GravaStar',
            'usb' => 'USB',
            'rgb' => 'RGB',
            'tkl' => 'TKL',
            'anc' => 'ANC',
            'dpi' => 'DPI',
            'led' => 'LED',
            'tft' => 'TFT',
            'pbt' => 'PBT',
            'he' => 'HE',
            'pro' => 'Pro',
            'max' => 'Max',
            'ultra' => 'Ultra',
            'plus' => 'Plus',
            'mini' => 'Mini',
            'air' => 'Air',
            'lite' => 'Lite',
            'v2' => 'V2',
            'v3' => 'V3',
            'v4' => 'V4',
            'ii' => 'II',
            'iii' => 'III',
            '3.5mm' => '3.5mm',
            'amd' => 'AMD',
            'rtx' => 'RTX',
            'gtx' => 'GTX',
            'rx' => 'RX',
            'ssd' => 'SSD',
            'hdd' => 'HDD',
            'nvme' => 'NVMe',
            'ram' => 'RAM',
            'psu' => 'PSU',
            'ddr4' => 'DDR4',
            'ddr5' => 'DDR5',
            'pta' => 'PTA',
            'oled' => 'OLED',
            'ips' => 'IPS',
            'fhd' => 'FHD',
            'qhd' => 'QHD',
            'uhd' => 'UHD',
            'zotac' => 'ZOTAC',
            'pny' => 'PNY',
            'galax' => 'GALAX',
            'xfx' => 'XFX',
            'asrock' => 'ASRock',
            'adata' => 'ADATA',
            'wd' => 'WD',
            'lg' => 'LG',
            'aoc' => 'AOC',
            'oppo' => 'OPPO',
            'poco' => 'POCO',
            'cpu' => 'CPU',
            'gpu' => 'GPU',
            'iphone' => 'iPhone',
            'ipad' => 'iPad',
            'macbook' => 'MacBook',
            'airpods' => 'AirPods',
            'imac' => 'iMac',
            'wifi' => 'Wi-Fi',
            'wi-fi' => 'Wi-Fi',
            'oneplus' => 'OnePlus',
            'deepcool' => 'DeepCool',
            'soundpeats' => 'SoundPEATS',
            'coolermaster' => 'CoolerMaster',
            'geforce' => 'GeForce',
            'radeon' => 'Radeon',
            'thinkpad' => 'ThinkPad',
            'thinkbook' => 'ThinkBook',
            'ideapad' => 'IdeaPad',
            'probook' => 'ProBook',
            'elitebook' => 'EliteBook',
            'vivobook' => 'VivoBook',
            'galaxy' => 'Galaxy',
            'pixel' => 'Pixel',
            'redmi' => 'Redmi',
            'ryzen' => 'Ryzen',
            'core' => 'Core',
            'tab' => 'Tab',
            'note' => 'Note',
            'fold' => 'Fold',
            'flip' => 'Flip',
            'edge' => 'Edge',
            'nitro' => 'Nitro',
            'victus' => 'Victus',
            'legion' => 'Legion',
            'essential' => 'Essential',
            'deathadder' => 'DeathAdder',
            'blackshark' => 'BlackShark',
            'blackwidow' => 'BlackWidow',
            'arctis' => 'Arctis',
            'nova' => 'Nova',
            'stinger' => 'Stinger',
        ];

        $modelTokens = $this->model_number
            ? array_flip(array_map('strtolower', explode(' ', $this->model_number)))
            : [];

        $words = preg_split('/\s+/', $title) ?: [];
        $formatted = array_map(function (string $word) use ($acronyms, $modelTokens): string {
            $lower = strtolower($word);

            if (isset($acronyms[$lower])) {
                return $acronyms[$lower];
            }

            $compact = str_replace('-', '', $lower);
            if (isset($modelTokens[$lower]) || isset($modelTokens[$compact]) || preg_match('/^[a-z]*\d+[a-z\d-]*$/i', $word) === 1) {
                return strtoupper($word);
            }

            return ucfirst($lower);
        }, $words);

        return implode(' ', $formatted);
    }

    /**
     * Format the canonical PTA approval tier as a human-readable badge label.
     */
    public function ptaLabel(): ?string
    {
        return match ($this->pta_status) {
            'pta_approved' => 'PTA Approved',
            'non_pta' => 'Non-PTA',
            'jv' => 'JV Locked',
            default => null,
        };
    }

    /**
     * Return Tailwind badge classes appropriate for the product's PTA status.
     */
    public function ptaBadgeClasses(): string
    {
        return match ($this->pta_status) {
            'pta_approved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
            'non_pta' => 'bg-amber-50 text-amber-800 border border-amber-200',
            'jv' => 'bg-rose-50 text-rose-700 border border-rose-200',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    /**
     * Compute the verified PKR price drop vs the prior lowest price, or 0.0 if none.
     */
    public function priceDropAmount(): float
    {
        if (
            $this->price_dropped_at === null
            || $this->current_min_price_pkr === null
            || $this->previous_min_price_pkr === null
        ) {
            return 0.0;
        }

        $diff = round((float) $this->previous_min_price_pkr - (float) $this->current_min_price_pkr, 0);

        return $diff >= 1.0 ? $diff : 0.0;
    }

    /**
     * Determine whether the product currently has a displayable PKR price drop.
     */
    public function hasPriceDrop(): bool
    {
        return $this->priceDropAmount() >= 1.0;
    }
}
