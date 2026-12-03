<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Commerce\DirectCatalogSyncService;
use App\Http\Controllers\Controller;
use App\Models\DirectProduct;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Internal Admin management of PriceScout's manufactured cable inventory,
 * bulk pricing tiers, selling mode toggles (wholesale / hybrid / retail), and margins.
 */
class AdminDirectProductController extends Controller
{
    private const CONNECTOR_FROM_OPTIONS = ['USB-A', 'Type-C'];

    private const CONNECTOR_TO_OPTIONS = ['Type-B', 'Type-C', 'Lightning'];

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly DirectCatalogSyncService $catalogSync,
    ) {}

    public function index(): View
    {
        return view('admin.direct-products', $this->buildViewPayload());
    }

    public function edit(DirectProduct $directProduct): View
    {
        return view('admin.direct-products', $this->buildViewPayload($directProduct->load('orderedTiers')));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProductPayload($request);
        $tiers = $this->extractValidatedTiers($request);

        if ($tiers === [] && in_array($validated['selling_mode'], [DirectProduct::MODE_WHOLESALE_ONLY, DirectProduct::MODE_HYBRID], true)) {
            return back()->withInput()->withErrors(['tiers' => 'At least one bulk price tier is required for wholesale or hybrid SKUs.']);
        }

        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title']);

        $created = DB::transaction(function () use ($validated, $tiers, $slug): DirectProduct {
            $product = DirectProduct::query()->create([
                'sku' => strtoupper(trim((string) $validated['sku'])),
                'title' => trim((string) $validated['title']),
                'slug' => $slug,
                'connector_from' => $validated['connector_from'],
                'connector_to' => $validated['connector_to'],
                'power_wattage' => (int) $validated['power_wattage'],
                'length_cm' => (int) $validated['length_cm'],
                'material' => trim((string) $validated['material']),
                'supported_protocols' => filled($validated['supported_protocols'] ?? null) ? trim((string) $validated['supported_protocols']) : null,
                'image_url' => filled($validated['image_url'] ?? null)
                    ? trim((string) $validated['image_url'])
                    : DirectProduct::presetImageForPair($validated['connector_from'], $validated['connector_to']),
                'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
                'selling_mode' => $validated['selling_mode'],
                'min_order_qty' => (int) $validated['min_order_qty'],
                'retail_price_pkr' => filled($validated['retail_price_pkr'] ?? null) ? (int) $validated['retail_price_pkr'] : null,
                'cost_price_pkr' => filled($validated['cost_price_pkr'] ?? null) ? (int) $validated['cost_price_pkr'] : null,
                'stock_qty' => (int) $validated['stock_qty'],
                'low_stock_threshold' => (int) $validated['low_stock_threshold'],
                'warranty_months' => (int) $validated['warranty_months'],
                'allow_sample_pack' => (bool) ($validated['allow_sample_pack'] ?? false),
                'sample_pack_qty' => (int) ($validated['sample_pack_qty'] ?? 5),
                'sample_pack_price_pkr' => filled($validated['sample_pack_price_pkr'] ?? null) ? (int) $validated['sample_pack_price_pkr'] : null,
                'is_active' => true,
                'linked_product_id' => $validated['linked_product_id'] ?? null,
            ]);

            foreach ($tiers as $tier) {
                $product->orderedTiers()->create($tier);
            }

            return $product;
        });

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'direct_product.created',
            target: $created,
            before: null,
            after: [
                'sku' => $created->sku,
                'selling_mode' => $created->selling_mode,
                'stock_qty' => $created->stock_qty,
                'tiers_count' => count($tiers),
            ],
            request: $request,
        );

        $this->catalogSync->syncProduct($created);

        return redirect()
            ->route('admin.direct-products.index')
            ->with('admin_status', "Created direct cable SKU {$created->sku} ({$created->title}).");
    }

    public function update(Request $request, DirectProduct $directProduct): RedirectResponse
    {
        $validated = $this->validateProductPayload($request, $directProduct->id);
        $tiers = $this->extractValidatedTiers($request);

        if ($tiers === [] && in_array($validated['selling_mode'], [DirectProduct::MODE_WHOLESALE_ONLY, DirectProduct::MODE_HYBRID], true)) {
            return back()->withInput()->withErrors(['tiers' => 'At least one bulk price tier is required for wholesale or hybrid SKUs.']);
        }

        $before = [
            'sku' => $directProduct->sku,
            'selling_mode' => $directProduct->selling_mode,
            'stock_qty' => $directProduct->stock_qty,
            'retail_price_pkr' => $directProduct->retail_price_pkr,
        ];

        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title'], $directProduct->id);

        DB::transaction(function () use ($directProduct, $validated, $tiers, $slug): void {
            $directProduct->update([
                'sku' => strtoupper(trim((string) $validated['sku'])),
                'title' => trim((string) $validated['title']),
                'slug' => $slug,
                'connector_from' => $validated['connector_from'],
                'connector_to' => $validated['connector_to'],
                'power_wattage' => (int) $validated['power_wattage'],
                'length_cm' => (int) $validated['length_cm'],
                'material' => trim((string) $validated['material']),
                'supported_protocols' => filled($validated['supported_protocols'] ?? null) ? trim((string) $validated['supported_protocols']) : null,
                'image_url' => filled($validated['image_url'] ?? null)
                    ? trim((string) $validated['image_url'])
                    : DirectProduct::presetImageForPair($validated['connector_from'], $validated['connector_to']),
                'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
                'selling_mode' => $validated['selling_mode'],
                'min_order_qty' => (int) $validated['min_order_qty'],
                'retail_price_pkr' => filled($validated['retail_price_pkr'] ?? null) ? (int) $validated['retail_price_pkr'] : null,
                'cost_price_pkr' => filled($validated['cost_price_pkr'] ?? null) ? (int) $validated['cost_price_pkr'] : null,
                'stock_qty' => (int) $validated['stock_qty'],
                'low_stock_threshold' => (int) $validated['low_stock_threshold'],
                'warranty_months' => (int) $validated['warranty_months'],
                'allow_sample_pack' => (bool) ($validated['allow_sample_pack'] ?? false),
                'sample_pack_qty' => (int) ($validated['sample_pack_qty'] ?? 5),
                'sample_pack_price_pkr' => filled($validated['sample_pack_price_pkr'] ?? null) ? (int) $validated['sample_pack_price_pkr'] : null,
                'linked_product_id' => $validated['linked_product_id'] ?? null,
            ]);

            $directProduct->orderedTiers()->delete();
            foreach ($tiers as $tier) {
                $directProduct->orderedTiers()->create($tier);
            }
        });

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'direct_product.updated',
            target: $directProduct,
            before: $before,
            after: [
                'sku' => $directProduct->sku,
                'selling_mode' => $directProduct->selling_mode,
                'stock_qty' => $directProduct->stock_qty,
                'retail_price_pkr' => $directProduct->retail_price_pkr,
            ],
            request: $request,
        );

        $this->catalogSync->syncProduct($directProduct->fresh());

        return redirect()
            ->route('admin.direct-products.index')
            ->with('admin_status', "Updated SKU {$directProduct->sku} and pricing tiers.");
    }

    public function updateSellingMode(Request $request, DirectProduct $directProduct): RedirectResponse
    {
        $validated = $request->validate([
            'selling_mode' => ['required', 'string', Rule::in(array_keys(DirectProduct::SELLING_MODES))],
            'retail_price_pkr' => ['nullable', 'integer', 'min:50', 'max:1000000'],
        ]);

        $newMode = (string) $validated['selling_mode'];
        $retailPrice = filled($validated['retail_price_pkr'] ?? null)
            ? (int) $validated['retail_price_pkr']
            : $directProduct->retail_price_pkr;

        if (in_array($newMode, [DirectProduct::MODE_HYBRID, DirectProduct::MODE_RETAIL_ONLY], true) && (int) ($retailPrice ?? 0) <= 0) {
            return back()->withErrors([
                'retail_price_pkr' => "Provide a positive retail unit price before switching {$directProduct->sku} to {$newMode}.",
            ]);
        }

        $before = [
            'selling_mode' => $directProduct->selling_mode,
            'retail_price_pkr' => $directProduct->retail_price_pkr,
        ];

        $directProduct->update([
            'selling_mode' => $newMode,
            'retail_price_pkr' => $retailPrice,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'direct_product.selling_mode_updated',
            target: $directProduct,
            before: $before,
            after: [
                'selling_mode' => $directProduct->selling_mode,
                'retail_price_pkr' => $directProduct->retail_price_pkr,
            ],
            request: $request,
        );

        $this->catalogSync->syncProduct($directProduct->fresh());

        return back()->with('admin_status', "Switched {$directProduct->sku} to {$directProduct->modeLabel()}.");
    }

    public function updateStock(Request $request, DirectProduct $directProduct): RedirectResponse
    {
        $validated = $request->validate([
            'stock_qty' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        $before = ['stock_qty' => (int) $directProduct->stock_qty];
        $directProduct->update(['stock_qty' => (int) $validated['stock_qty']]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'direct_product.stock_updated',
            target: $directProduct,
            before: $before,
            after: ['stock_qty' => (int) $directProduct->stock_qty],
            request: $request,
        );

        $this->catalogSync->syncProduct($directProduct->fresh());

        return back()->with('admin_status', "Updated stock for {$directProduct->sku} to ".number_format($directProduct->stock_qty).' pcs.');
    }

    public function toggleActive(Request $request, DirectProduct $directProduct): RedirectResponse
    {
        $before = ['is_active' => (bool) $directProduct->is_active];
        $directProduct->update(['is_active' => ! $directProduct->is_active]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'direct_product.toggled',
            target: $directProduct,
            before: $before,
            after: ['is_active' => (bool) $directProduct->is_active],
            request: $request,
        );

        $this->catalogSync->syncProduct($directProduct->fresh());

        return back()->with('admin_status', "{$directProduct->sku} marked ".($directProduct->is_active ? 'active' : 'paused').'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildViewPayload(?DirectProduct $editingProduct = null): array
    {
        $products = DirectProduct::query()
            ->with('orderedTiers')
            ->orderByDesc('is_active')
            ->orderBy('power_wattage')
            ->orderBy('id')
            ->get();

        return [
            'products' => $products,
            'editingProduct' => $editingProduct,
            'modes' => DirectProduct::SELLING_MODES,
            'connectorFromOptions' => self::CONNECTOR_FROM_OPTIONS,
            'connectorToOptions' => self::CONNECTOR_TO_OPTIONS,
            'imagePresets' => DirectProduct::IMAGE_PRESETS,
            'lowStockCount' => $products->filter(fn (DirectProduct $p): bool => $p->isLowStock())->count(),
            'totalStockUnits' => $products->sum('stock_qty'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProductPayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('direct_products', 'sku')->ignore($ignoreId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'connector_from' => ['required', 'string', Rule::in(self::CONNECTOR_FROM_OPTIONS)],
            'connector_to' => ['required', 'string', Rule::in(self::CONNECTOR_TO_OPTIONS)],
            'power_wattage' => ['required', 'integer', 'min:5', 'max:240'],
            'length_cm' => ['required', 'integer', 'min:10', 'max:1000'],
            'material' => ['required', 'string', 'max:100'],
            'supported_protocols' => ['nullable', 'string', 'max:255'],
            'image_url' => [
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $raw = trim((string) $value);
                    if ($raw === '') {
                        return;
                    }

                    $presetPaths = array_column(DirectProduct::IMAGE_PRESETS, 'path');
                    if (in_array($raw, $presetPaths, true)) {
                        return;
                    }

                    if (! filter_var($raw, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $raw)) {
                        $fail('Image must be a built-in cable preset or a valid HTTP/HTTPS image URL.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'selling_mode' => ['required', 'string', Rule::in(array_keys(DirectProduct::SELLING_MODES))],
            'min_order_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'retail_price_pkr' => [
                Rule::requiredIf(fn () => in_array($request->input('selling_mode'), [DirectProduct::MODE_HYBRID, DirectProduct::MODE_RETAIL_ONLY], true)),
                'nullable',
                'integer',
                'min:50',
                'max:1000000',
            ],
            'cost_price_pkr' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:10000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
            'allow_sample_pack' => ['nullable', 'boolean'],
            'sample_pack_qty' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sample_pack_price_pkr' => ['nullable', 'integer', 'min:50', 'max:500000'],
            'linked_product_id' => ['nullable', 'integer', Rule::exists(Product::class, 'id')],
        ]);
    }

    /**
     * @return list<array{min_qty: int, max_qty: int|null, unit_price_pkr: int, pack_label: string|null}>
     */
    private function extractValidatedTiers(Request $request): array
    {
        $rawTiers = $request->input('tiers', []);
        if (! is_array($rawTiers)) {
            return [];
        }

        $parsed = [];
        foreach ($rawTiers as $row) {
            if (! is_array($row)) {
                continue;
            }
            $minQty = isset($row['min_qty']) && is_numeric($row['min_qty']) ? (int) $row['min_qty'] : 0;
            $unitPrice = isset($row['unit_price_pkr']) && is_numeric($row['unit_price_pkr']) ? (int) $row['unit_price_pkr'] : 0;

            if ($minQty < 1 || $unitPrice < 1) {
                continue;
            }

            $maxQty = isset($row['max_qty']) && is_numeric($row['max_qty']) && (int) $row['max_qty'] >= $minQty
                ? (int) $row['max_qty']
                : null;
            $packLabel = filled($row['pack_label'] ?? null) ? Str::limit(trim((string) $row['pack_label']), 120, '') : null;

            $parsed[$minQty] = [
                'min_qty' => $minQty,
                'max_qty' => $maxQty,
                'unit_price_pkr' => $unitPrice,
                'pack_label' => $packLabel,
            ];
        }

        ksort($parsed);

        return array_values($parsed);
    }

    private function uniqueSlug(?string $requestedSlug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) ($requestedSlug ?: $title)));
        if ($base === '') {
            $base = 'direct-cable';
        }

        $candidate = $base;
        $counter = 2;

        while (
            DirectProduct::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }
}
