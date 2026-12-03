<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * First-party manufactured tech cable SKU sold in bulk wholesale cartons
 * and/or single retail units, kept completely isolated from scraped third-party listings.
 */
class DirectProduct extends Model
{
    public const MODE_WHOLESALE_ONLY = 'wholesale_only';

    public const MODE_HYBRID = 'hybrid';

    public const MODE_RETAIL_ONLY = 'retail_only';

    /**
     * Built-in cable SVG visuals keyed by connector pair ("USB-A->Type-C", etc.).
     *
     * @var array<string, array{path: string, label: string}>
     */
    public const IMAGE_PRESETS = [
        'USB-A->Type-B' => [
            'path' => '/images/cables/usb-a-to-type-b.svg',
            'label' => 'USB-A to Micro-USB (Type-B) 18W Graphic',
        ],
        'USB-A->Type-C' => [
            'path' => '/images/cables/usb-a-to-type-c.svg',
            'label' => 'USB-A to Type-C 33W Turbo Graphic',
        ],
        'Type-C->Type-C' => [
            'path' => '/images/cables/type-c-to-type-c.svg',
            'label' => 'Type-C to Type-C 65W PD Graphic',
        ],
        'Type-C->Lightning' => [
            'path' => '/images/cables/type-c-to-lightning.svg',
            'label' => 'Type-C to Lightning 27W PD Graphic',
        ],
    ];

    /**
     * @var array<string, string>
     */
    public const SELLING_MODES = [
        self::MODE_WHOLESALE_ONLY => 'Wholesale Bulk Only',
        self::MODE_HYBRID => 'Hybrid (Bulk + Retail)',
        self::MODE_RETAIL_ONLY => 'Single-Unit Retail Only',
    ];

    /**
     * Never expose internal manufacturing cost outside Admin reports.
     *
     * @var list<string>
     */
    protected $hidden = [
        'cost_price_pkr',
    ];

    protected $fillable = [
        'sku',
        'title',
        'slug',
        'connector_from',
        'connector_to',
        'power_wattage',
        'length_cm',
        'material',
        'supported_protocols',
        'image_url',
        'description',
        'selling_mode',
        'min_order_qty',
        'retail_price_pkr',
        'cost_price_pkr',
        'stock_qty',
        'low_stock_threshold',
        'warranty_months',
        'allow_sample_pack',
        'sample_pack_qty',
        'sample_pack_price_pkr',
        'is_active',
        'linked_product_id',
    ];

    protected function casts(): array
    {
        return [
            'power_wattage' => 'integer',
            'length_cm' => 'integer',
            'min_order_qty' => 'integer',
            'retail_price_pkr' => 'integer',
            'cost_price_pkr' => 'integer',
            'stock_qty' => 'integer',
            'low_stock_threshold' => 'integer',
            'warranty_months' => 'integer',
            'allow_sample_pack' => 'boolean',
            'sample_pack_qty' => 'integer',
            'sample_pack_price_pkr' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function orderedTiers(): HasMany
    {
        return $this->hasMany(DirectPriceTier::class)->orderBy('min_qty', 'asc');
    }

    public function tiers(): HasMany
    {
        return $this->orderedTiers();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(DirectOrderItem::class);
    }

    public function linkedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'linked_product_id');
    }

    public function connectorPairLabel(): string
    {
        return "{$this->connector_from} → {$this->connector_to}";
    }

    public static function presetImageForPair(?string $from, ?string $to): string
    {
        $pairKey = trim((string) $from).'->'.trim((string) $to);

        return self::IMAGE_PRESETS[$pairKey]['path']
            ?? self::IMAGE_PRESETS['USB-A->Type-C']['path'];
    }

    /**
     * Resolve custom cable image or fall back to the connector-pair SVG graphic.
     */
    public function resolvedImageUrl(): string
    {
        $raw = trim((string) ($this->image_url ?? ''));
        if ($raw !== '') {
            return $raw;
        }

        return self::presetImageForPair($this->connector_from, $this->connector_to);
    }

    public function modeLabel(): string
    {
        return self::SELLING_MODES[$this->selling_mode] ?? ucfirst((string) $this->selling_mode);
    }

    public function isLowStock(): bool
    {
        return $this->stock_qty <= $this->low_stock_threshold;
    }

    public function lowestBulkPricePkr(): ?int
    {
        $tiers = $this->relationLoaded('orderedTiers')
            ? $this->orderedTiers
            : $this->orderedTiers()->get();

        $min = $tiers->min('unit_price_pkr');

        return $min !== null ? (int) $min : null;
    }

    public function highestBulkPricePkr(): ?int
    {
        $tiers = $this->relationLoaded('orderedTiers')
            ? $this->orderedTiers
            : $this->orderedTiers()->get();

        $max = $tiers->max('unit_price_pkr');

        return $max !== null ? (int) $max : null;
    }

    /**
     * Internal Admin gross margin percentage calculated against lowest bulk tier (or retail price).
     */
    public function internalGrossMarginPercent(): ?float
    {
        $cost = (int) ($this->cost_price_pkr ?? 0);
        if ($cost <= 0) {
            return null;
        }

        $baselinePrice = $this->lowestBulkPricePkr() ?? (int) ($this->retail_price_pkr ?? 0);
        if ($baselinePrice <= 0) {
            return null;
        }

        return round((($baselinePrice - $cost) / $baselinePrice) * 100, 1);
    }
}
