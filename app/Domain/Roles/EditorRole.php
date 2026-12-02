<?php

namespace App\Domain\Roles;

/**
 * Baseline catalog moderation & shopper report handling role.
 */
class EditorRole extends AbstractStaffRole
{
    public function key(): string
    {
        return 'editor';
    }

    public function label(): string
    {
        return 'Editor';
    }

    public function badgeClasses(): string
    {
        return 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30';
    }

    public function permissions(): array
    {
        return [
            'overview.view',
            'catalog.view',
            'catalog.moderate',
            'reports.view',
            'reports.manage',
            'guides.view',
            'guides.manage',
        ];
    }

    public function navigation(): array
    {
        return [
            $this->navItem('Overview', 'admin.dashboard', ['admin.dashboard']),
            $this->navItem('Products & Catalog', 'admin.products.index', ['admin.products.*', 'admin.listings.*']),
            $this->navItem('Catalog Rules', 'admin.catalog-rules.index', ['admin.catalog-rules.*']),
            $this->navItem('Buying Guides', 'admin.guides.index', ['admin.guides.*']),
            $this->navItem('Price Reports', 'admin.reports.index', ['admin.reports.*'], 'open_reports'),
        ];
    }

    public function defaultWidgetKeys(): array
    {
        return [
            'catalog_health',
            'open_reports_queue',
        ];
    }
}
