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
            $this->navItem('Overview', 'admin.dashboard', ['admin.dashboard']),
            $this->navItem('Click Analytics', 'admin.analytics.index', ['admin.analytics.*']),
            $this->navItem('Search Intelligence', 'admin.search.index', ['admin.search.*']),
            $this->navItem('Partner Pipeline', 'admin.partners.index', ['admin.partners.*']),
            $this->navItem('Direct Orders', 'admin.orders.index', ['admin.orders.*']),
            $this->navItem('Direct Cables', 'admin.direct-products.index', ['admin.direct-products.*']),
            $this->navItem('Stores & Scrapers', 'admin.stores.index', ['admin.stores.*']),
            $this->navItem('Products & Affiliates', 'admin.products.index', ['admin.products.*', 'admin.listings.*']),
            $this->navItem('Catalog Rules', 'admin.catalog-rules.index', ['admin.catalog-rules.*']),
            $this->navItem('Buying Guides', 'admin.guides.index', ['admin.guides.*']),
            $this->navItem('Marketing & Settings', 'admin.settings.index', ['admin.settings.*']),
            $this->navItem('Price Reports', 'admin.reports.index', ['admin.reports.*'], 'open_reports'),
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
