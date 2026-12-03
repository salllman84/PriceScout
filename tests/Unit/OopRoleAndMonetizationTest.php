<?php

namespace Tests\Unit;

use App\Domain\Monetization\DefaultUtmReferralStrategy;
use App\Domain\Monetization\OutboundClickResolver;
use App\Domain\Monetization\PerListingAffiliateStrategy;
use App\Domain\Monetization\StoreTemplateAffiliateStrategy;
use App\Domain\Pricing\CompetitorMatrixService;
use App\Domain\Roles\AbstractStaffRole;
use App\Domain\Roles\DirectFulfillmentRole;
use App\Domain\Roles\EditorRole;
use App\Domain\Roles\MarketerRole;
use App\Domain\Roles\MerchantRole;
use App\Domain\Roles\StaffRoleFactory;
use App\Domain\Roles\StaffRoleInterface;
use App\Domain\Roles\SuperAdminRole;
use App\Domain\Widgets\CatalogHealthWidget;
use App\Domain\Widgets\ClickVelocityWidget;
use App\Domain\Widgets\CompetitorLeaderWidget;
use App\Domain\Widgets\DashboardWidgetRegistry;
use App\Domain\Widgets\DirectCommerceWidget;
use App\Domain\Widgets\OpenReportsQueueWidget;
use App\Domain\Widgets\RecentAuditActivityWidget;
use App\Domain\Widgets\RevenueEstimateWidget;
use App\Domain\Widgets\ScraperFleetSlaWidget;
use App\Domain\Widgets\SystemHealthWidget;
use App\Domain\Widgets\ZeroResultSearchWidget;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Services\ProductSearchService;
use LogicException;
use Tests\TestCase;

class OopRoleAndMonetizationTest extends TestCase
{
    public function test_role_hierarchy_implements_multi_level_inheritance_and_factory_resolution(): void
    {
        $editor = new EditorRole();
        $marketer = new MarketerRole();
        $superAdmin = new SuperAdminRole();

        $this->assertInstanceOf(StaffRoleInterface::class, $editor);
        $this->assertInstanceOf(AbstractStaffRole::class, $editor);
        $this->assertInstanceOf(EditorRole::class, $marketer);
        $this->assertInstanceOf(MarketerRole::class, $superAdmin);
        $this->assertInstanceOf(EditorRole::class, $superAdmin);

        // Inherited capabilities accumulate cleanly up the hierarchy.
        $this->assertTrue($editor->can('catalog.moderate'));
        $this->assertFalse($editor->can('analytics.view'));
        $this->assertFalse($editor->can('users.manage'));

        $this->assertTrue($marketer->can('catalog.moderate'));
        $this->assertTrue($marketer->can('analytics.view'));
        $this->assertTrue($marketer->can('settings.manage'));
        $this->assertFalse($marketer->can('users.manage'));
        $this->assertFalse($marketer->can('audit.view'));

        $this->assertTrue($superAdmin->can('catalog.moderate'));
        $this->assertTrue($superAdmin->can('settings.manage'));
        $this->assertTrue($superAdmin->can('users.manage'));
        $this->assertTrue($superAdmin->can('audit.view'));
        $this->assertTrue($superAdmin->can('roles.impersonate'));

        $this->assertInstanceOf(SuperAdminRole::class, StaffRoleFactory::make('super_admin'));
        $this->assertInstanceOf(MarketerRole::class, StaffRoleFactory::make('marketer'));
        $this->assertInstanceOf(EditorRole::class, StaffRoleFactory::make('editor'));
        $this->assertInstanceOf(MerchantRole::class, StaffRoleFactory::make('merchant'));
        $this->assertInstanceOf(DirectFulfillmentRole::class, StaffRoleFactory::make('fulfillment'));
        $this->assertInstanceOf(EditorRole::class, StaffRoleFactory::make('unknown_role'));

        // Multi-branch verification: MerchantRole & DirectFulfillmentRole branch directly from AbstractStaffRole.
        $merchant = new MerchantRole();
        $this->assertInstanceOf(StaffRoleInterface::class, $merchant);
        $this->assertInstanceOf(AbstractStaffRole::class, $merchant);
        $this->assertNotInstanceOf(EditorRole::class, $merchant);
        $this->assertTrue($merchant->can('partner.overview'));
        $this->assertFalse($merchant->can('overview.view'));
        $this->assertFalse($merchant->can('catalog.moderate'));

        $fulfillment = new DirectFulfillmentRole();
        $this->assertInstanceOf(StaffRoleInterface::class, $fulfillment);
        $this->assertInstanceOf(AbstractStaffRole::class, $fulfillment);
        $this->assertNotInstanceOf(EditorRole::class, $fulfillment);
        $this->assertNotInstanceOf(MerchantRole::class, $fulfillment);
        $this->assertTrue($fulfillment->can('overview.view'));
        $this->assertTrue($fulfillment->can('commerce.orders.view'));
        $this->assertTrue($fulfillment->can('commerce.orders.manage'));
        $this->assertTrue($fulfillment->can('commerce.stock.manage'));
        $this->assertTrue($fulfillment->can('commerce.invoices.export'));
        $this->assertFalse($fulfillment->can('commerce.manage'));
        $this->assertFalse($fulfillment->can('catalog.moderate'));
        $this->assertFalse($fulfillment->can('analytics.view'));
        $this->assertFalse($fulfillment->can('users.manage'));
    }

    public function test_polymorphic_navigation_and_widget_registry_filter_by_role(): void
    {
        $editorNav = array_column((new EditorRole())->navigation(), 'label');
        $this->assertSame(['Overview', 'Products & Catalog', 'Catalog Rules', 'Price Reports', 'Buying Guides'], $editorNav);

        $merchantNav = array_column((new MerchantRole())->navigation(), 'label');
        $this->assertSame(['Partner Overview', 'Traffic & Statements', 'Store Profile', 'Price Disputes'], $merchantNav);

        $fulfillmentNav = array_column((new DirectFulfillmentRole())->navigation(), 'label');
        $this->assertSame(['Overview', 'Direct Orders', 'Cable Inventory'], $fulfillmentNav);

        $marketerNav = array_column((new MarketerRole())->navigation(), 'label');
        $this->assertSame([
            'Overview',
            'Direct Orders',
            'Cable Inventory',
            'Connected Stores',
            'Comparison Catalog',
            'Click & Revenue',
            'Partner Leads',
            'Catalog Rules',
            'Price Reports',
            'Search Intelligence',
            'Buying Guides',
            'Site & Commerce Settings',
        ], $marketerNav);

        $superNav = array_column((new SuperAdminRole())->navigation(), 'label');
        $this->assertSame([
            'Overview',
            'Direct Orders',
            'Cable Inventory',
            'Connected Stores',
            'Comparison Catalog',
            'Click & Revenue',
            'Partner Leads',
            'Catalog Rules',
            'Price Reports',
            'Search Intelligence',
            'Buying Guides',
            'Site & Commerce Settings',
            'Team Management',
            'Audit Log',
            'System & Webhooks',
        ], $superNav);

        $fulfillmentGroups = array_column((new DirectFulfillmentRole())->groupedNavigation(), 'key');
        $this->assertSame(['command', 'in_store'], $fulfillmentGroups);

        $editorGroups = array_column((new EditorRole())->groupedNavigation(), 'key');
        $this->assertSame(['command', 'out_store', 'platform'], $editorGroups);

        $superGroups = array_column((new SuperAdminRole())->groupedNavigation(), 'key');
        $this->assertSame(['command', 'in_store', 'out_store', 'platform'], $superGroups);

        $registry = new DashboardWidgetRegistry();
        $registry->register(new RecentAuditActivityWidget());
        $registry->register(new SystemHealthWidget(new \App\Domain\System\SystemDiagnosticsService()));
        $registry->register(new CatalogHealthWidget(new ProductSearchService()));
        $registry->register(new DirectCommerceWidget());
        $registry->register(new ClickVelocityWidget());
        $registry->register(new RevenueEstimateWidget());
        $registry->register(new ScraperFleetSlaWidget());
        $registry->register(new CompetitorLeaderWidget(new CompetitorMatrixService()));
        $registry->register(new OpenReportsQueueWidget());
        $registry->register(new ZeroResultSearchWidget());

        $this->assertSame([], $registry->forRole(new MerchantRole()));

        $fulfillmentWidgets = array_map(fn ($w) => $w->key(), $registry->forRole(new DirectFulfillmentRole()));
        $this->assertSame(['direct_commerce'], $fulfillmentWidgets);
        $this->assertSame(['in_store'], $registry->availableDomainsForRole(new DirectFulfillmentRole()));
        $this->assertSame(['in_store', 'out_store'], $registry->availableDomainsForRole(new MarketerRole()));
        $this->assertSame(['in_store', 'out_store', 'platform'], $registry->availableDomainsForRole(new SuperAdminRole()));

        $editorWidgets = array_map(fn ($w) => $w->key(), $registry->forRole(new EditorRole()));
        $this->assertSame(['catalog_health', 'open_reports_queue'], $editorWidgets);

        $marketerWidgets = array_map(fn ($w) => $w->key(), $registry->forRole(new MarketerRole()));
        $this->assertSame([
            'catalog_health',
            'direct_commerce',
            'click_velocity',
            'revenue_estimate',
            'scraper_fleet_sla',
            'competitor_leader',
            'open_reports_queue',
            'zero_result_searches',
        ], $marketerWidgets);

        $superWidgets = array_map(fn ($w) => $w->key(), $registry->forRole(new SuperAdminRole()));
        $this->assertSame([
            'catalog_health',
            'direct_commerce',
            'click_velocity',
            'revenue_estimate',
            'scraper_fleet_sla',
            'competitor_leader',
            'open_reports_queue',
            'zero_result_searches',
            'recent_audit_activity',
            'system_health',
        ], $superWidgets);

        $this->assertSame(
            ['direct_commerce'],
            array_map(fn ($w) => $w->key(), $registry->forRole(new SuperAdminRole(), 'in_store'))
        );
        $this->assertSame(
            ['recent_audit_activity', 'system_health'],
            array_map(fn ($w) => $w->key(), $registry->forRole(new SuperAdminRole(), 'platform'))
        );
    }

    public function test_outbound_click_resolver_applies_strategy_priority_chain(): void
    {
        $resolver = new OutboundClickResolver(
            new PerListingAffiliateStrategy(),
            new StoreTemplateAffiliateStrategy(),
            new DefaultUtmReferralStrategy(),
        );

        $storeWithTemplate = new Store(['affiliate_url_template' => 'https://store.partner/go?u={encoded_url}']);
        $storeWithoutTemplate = new Store(['affiliate_url_template' => null]);

        // Priority 1: per-listing custom affiliate URL
        $listingCustom = new StoreListing([
            'product_url' => 'https://shop.pk/item-1',
            'custom_affiliate_url' => 'https://sponsor.pk/custom?dest={encoded_url}',
        ]);
        $listingCustom->setRelation('store', $storeWithTemplate);

        $customOutcome = $resolver->resolveOutcome($listingCustom);
        $this->assertSame('custom_affiliate', $customOutcome['channel']);
        $this->assertSame('https://sponsor.pk/custom?dest=https%3A%2F%2Fshop.pk%2Fitem-1', $customOutcome['url']);

        // Priority 2: store template
        $listingStore = new StoreListing([
            'product_url' => 'https://shop.pk/item-2',
            'custom_affiliate_url' => null,
        ]);
        $listingStore->setRelation('store', $storeWithTemplate);

        $storeOutcome = $resolver->resolveOutcome($listingStore);
        $this->assertSame('store_affiliate', $storeOutcome['channel']);
        $this->assertSame('https://store.partner/go?u=https%3A%2F%2Fshop.pk%2Fitem-2', $storeOutcome['url']);

        // Priority 3: default UTM referral fallback preserving query params
        $listingUtm = new StoreListing([
            'product_url' => 'https://shop.pk/item-3?ref=abc#offers',
            'custom_affiliate_url' => null,
        ]);
        $listingUtm->setRelation('store', $storeWithoutTemplate);

        $utmOutcome = $resolver->resolveOutcome($listingUtm);
        $this->assertSame('utm_referral', $utmOutcome['channel']);
        $this->assertSame('https://shop.pk/item-3?ref=abc&utm_source=pricescout&utm_medium=referral#offers', $utmOutcome['url']);
    }

    public function test_audit_log_model_enforces_immutability(): void
    {
        $log = new AuditLog([
            'actor_email' => 'admin@pricescout.pk',
            'actor_role' => 'super_admin',
            'action' => 'test.event',
        ]);
        $log->exists = true;

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }
}
