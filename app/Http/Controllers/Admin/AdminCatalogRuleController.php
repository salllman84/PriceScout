<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\CatalogGuardrailService;
use App\Http\Controllers\Controller;
use App\Models\BrandAlias;
use App\Models\CatalogQuarantineRule;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Manages cached dynamic Brand Aliases & Spam/Accessory Quarantine guardrails (/admin/catalog-rules).
 */
class AdminCatalogRuleController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
    {
        return view('admin.catalog-rules', [
            'aliases' => BrandAlias::query()->orderBy('canonical_brand')->orderBy('alias')->get(),
            'rules' => CatalogQuarantineRule::query()->latest()->get(),
            'departments' => config('categories.departments', []),
            'categories' => config('categories.items', []),
            'ruleTypes' => CatalogQuarantineRule::RULE_TYPES,
        ]);
    }

    public function storeAlias(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'alias' => ['required', 'string', 'max:100'],
            'canonical_brand' => ['required', 'string', 'max:100'],
        ]);

        $aliasKey = mb_strtolower(trim((string) $validated['alias']), 'UTF-8');
        $canonical = trim((string) $validated['canonical_brand']);

        $alias = BrandAlias::query()->updateOrCreate(
            ['alias' => $aliasKey],
            ['canonical_brand' => $canonical, 'is_active' => true]
        );

        CatalogGuardrailService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'catalog_alias.saved',
            target: $alias,
            before: null,
            after: ['alias' => $alias->alias, 'canonical_brand' => $alias->canonical_brand],
            request: $request,
        );

        return back()->with('admin_status', "Saved brand alias \"{$alias->alias}\" → {$alias->canonical_brand}.");
    }

    public function toggleAlias(Request $request, BrandAlias $alias): RedirectResponse
    {
        $before = ['is_active' => (bool) $alias->is_active];
        $alias->update(['is_active' => ! $alias->is_active]);
        CatalogGuardrailService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'catalog_alias.toggled',
            target: $alias,
            before: $before,
            after: ['is_active' => (bool) $alias->is_active],
            request: $request,
        );

        return back()->with('admin_status', "Brand alias \"{$alias->alias}\" ".($alias->is_active ? 'enabled' : 'disabled').'.');
    }

    public function destroyAlias(Request $request, BrandAlias $alias): RedirectResponse
    {
        $snapshot = ['alias' => $alias->alias, 'canonical_brand' => $alias->canonical_brand];
        $alias->delete();
        CatalogGuardrailService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'catalog_alias.deleted',
            target: null,
            before: $snapshot,
            after: null,
            request: $request,
        );

        return back()->with('admin_status', "Deleted brand alias \"{$snapshot['alias']}\".");
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $departments = array_keys((array) config('categories.departments', []));
        $categories = array_keys((array) config('categories.items', []));

        $validated = $request->validate([
            'department_slug' => ['nullable', 'string', Rule::in($departments)],
            'category_slug' => ['nullable', 'string', Rule::in($categories)],
            'rule_type' => ['required', 'string', Rule::in(array_keys(CatalogQuarantineRule::RULE_TYPES))],
            'rule_value' => ['required', 'string', 'max:255'],
        ]);

        $ruleValue = trim((string) $validated['rule_value']);
        if ($validated['rule_type'] === CatalogQuarantineRule::RULE_MIN_PRICE_PKR) {
            if (! is_numeric($ruleValue) || (float) $ruleValue <= 0) {
                return back()->withErrors(['rule_value' => 'Minimum price threshold must be a positive PKR amount.']);
            }
            $ruleValue = (string) ((int) round((float) $ruleValue));
        } else {
            $ruleValue = mb_strtolower($ruleValue, 'UTF-8');
        }

        $rule = CatalogQuarantineRule::query()->create([
            'department_slug' => filled($validated['department_slug'] ?? null) ? $validated['department_slug'] : null,
            'category_slug' => filled($validated['category_slug'] ?? null) ? $validated['category_slug'] : null,
            'rule_type' => $validated['rule_type'],
            'rule_value' => $ruleValue,
            'is_active' => true,
        ]);

        CatalogGuardrailService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'catalog_quarantine.created',
            target: $rule,
            before: null,
            after: [
                'department_slug' => $rule->department_slug,
                'category_slug' => $rule->category_slug,
                'rule_type' => $rule->rule_type,
                'rule_value' => $rule->rule_value,
            ],
            request: $request,
        );

        return back()->with('admin_status', 'Added catalog quarantine rule.');
    }

    public function toggleRule(Request $request, CatalogQuarantineRule $rule): RedirectResponse
    {
        $before = ['is_active' => (bool) $rule->is_active];
        $rule->update(['is_active' => ! $rule->is_active]);
        CatalogGuardrailService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'catalog_quarantine.toggled',
            target: $rule,
            before: $before,
            after: ['is_active' => (bool) $rule->is_active],
            request: $request,
        );

        return back()->with('admin_status', 'Updated quarantine rule status.');
    }

    public function destroyRule(Request $request, CatalogQuarantineRule $rule): RedirectResponse
    {
        $snapshot = [
            'rule_type' => $rule->rule_type,
            'rule_value' => $rule->rule_value,
            'department_slug' => $rule->department_slug,
        ];
        $rule->delete();
        CatalogGuardrailService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'catalog_quarantine.deleted',
            target: null,
            before: $snapshot,
            after: null,
            request: $request,
        );

        return back()->with('admin_status', 'Deleted catalog quarantine rule.');
    }
}
