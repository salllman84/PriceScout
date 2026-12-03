<?php

namespace App\Domain\Roles;

/**
 * Growth & monetization role extending EditorRole with referral analytics,
 * store scraper controls, affiliate management, and site marketing settings.
 */
class MarketerRole extends EditorRole
{
    public function key(): string
    {
        return 'marketer';
    }

    public function label(): string
    {
        return 'Marketer';
    }

    public function badgeClasses(): string
    {
        return 'bg-sky-500/20 text-sky-300 border border-sky-400/30';
    }

    public function permissions(): array
    {
        return array_values(array_unique(array_merge(parent::permissions(), [
            'analytics.view',
            'analytics.export',
            'stores.view',
            'stores.manage',
            'affiliates.manage',
            'featured.manage',
            'settings.manage',
            'search.view',
            'search.manage',
            'partners.view',
            'partners.manage',
            'commerce.view',
            'commerce.manage',
            'commerce.orders.view',
            'commerce.orders.manage',
            'commerce.stock.manage',
            'commerce.invoices.export',
        ])));
    }

    public function navigation(): array
    {
        return [
            $this->navItem('Overview', 'admin.dashboard', ['admin.dashboard'], null, self::GROUP_COMMAND),
            $this->navItem('Direct Orders', 'admin.orders.index', ['admin.orders.*'], null, self::GROUP_IN_STORE),
            $this->navItem('Cable Inventory', 'admin.direct-products.index', ['admin.direct-products.*'], null, self::GROUP_IN_STORE),
            $this->navItem('Connected Stores', 'admin.stores.index', ['admin.stores.*'], null, self::GROUP_OUT_STORE),
            $this->navItem('Comparison Catalog', 'admin.products.index', ['admin.products.*', 'admin.listings.*'], null, self::GROUP_OUT_STORE),
            $this->navItem('Click & Revenue', 'admin.analytics.index', ['admin.analytics.*'], null, self::GROUP_OUT_STORE),
            $this->navItem('Partner Leads', 'admin.partners.index', ['admin.partners.*'], null, self::GROUP_OUT_STORE),
            $this->navItem('Catalog Rules', 'admin.catalog-rules.index', ['admin.catalog-rules.*'], null, self::GROUP_OUT_STORE),
            $this->navItem('Price Reports', 'admin.reports.index', ['admin.reports.*'], 'open_reports', self::GROUP_OUT_STORE),
            $this->navItem('Search Intelligence', 'admin.search.index', ['admin.search.*'], null, self::GROUP_PLATFORM),
            $this->navItem('Buying Guides', 'admin.guides.index', ['admin.guides.*'], null, self::GROUP_PLATFORM),
            $this->navItem('Site & Commerce Settings', 'admin.settings.index', ['admin.settings.*'], null, self::GROUP_PLATFORM),
        ];
    }

    public function defaultWidgetKeys(): array
    {
        return [
            'catalog_health',
            'direct_commerce',
            'click_velocity',
            'revenue_estimate',
            'competitor_leader',
            'scraper_fleet_sla',
            'open_reports_queue',
            'zero_result_searches',
        ];
    }
}
