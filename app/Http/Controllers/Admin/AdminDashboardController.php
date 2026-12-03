<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Widgets\DashboardWidgetInterface;
use App\Domain\Widgets\DashboardWidgetRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Resolves and renders role-authorized dashboard widgets polymorphically,
 * segmented cleanly into In-Store (Direct Cables), Out-Store (Comparison), and Platform Operations.
 */
class AdminDashboardController extends Controller
{
    /**
     * @var array<string, array{label: string, subtitle: string, tab: string}>
     */
    private const DOMAIN_SECTIONS = [
        DashboardWidgetInterface::DOMAIN_IN_STORE => [
            'tab' => 'In-Store (Our Cables)',
            'label' => 'In-Store: PriceScout Direct Cables',
            'subtitle' => 'First-party manufactured cables, warehouse fulfillment & stock',
        ],
        DashboardWidgetInterface::DOMAIN_OUT_STORE => [
            'tab' => 'Out-Store (External)',
            'label' => 'Out-Store: External Price Comparison',
            'subtitle' => 'Connected retail stores, affiliate clicks, catalog health & shopper reports',
        ],
        DashboardWidgetInterface::DOMAIN_PLATFORM => [
            'tab' => 'Platform Ops',
            'label' => 'Platform Operations',
            'subtitle' => 'Immutable security audit trail, webhooks & server runtime health',
        ],
    ];

    public function __construct(
        private readonly DashboardWidgetRegistry $widgetRegistry,
    ) {}

    public function __invoke(Request $request): View
    {
        $roleProfile = $request->user()->roleProfile();
        $availableDomains = $this->widgetRegistry->availableDomainsForRole($roleProfile);

        $requestedScope = strtolower(trim((string) $request->query('scope', 'all')));
        $activeScope = ($requestedScope === 'all' || in_array($requestedScope, $availableDomains, true))
            ? $requestedScope
            : 'all';

        $widgets = $this->widgetRegistry->forRole($roleProfile, $activeScope);

        $sections = [];
        foreach (self::DOMAIN_SECTIONS as $domainKey => $meta) {
            $domainWidgets = array_values(array_filter(
                $widgets,
                fn (DashboardWidgetInterface $widget): bool => $widget->domain() === $domainKey
            ));

            if ($domainWidgets !== []) {
                $sections[] = [
                    'key' => $domainKey,
                    'label' => $meta['label'],
                    'subtitle' => $meta['subtitle'],
                    'widgets' => $domainWidgets,
                ];
            }
        }

        return view('admin.dashboard', [
            'widgets' => $widgets,
            'sections' => $sections,
            'availableDomains' => $availableDomains,
            'domainMeta' => self::DOMAIN_SECTIONS,
            'activeScope' => $activeScope,
            'activeRole' => $roleProfile,
        ]);
    }
}
