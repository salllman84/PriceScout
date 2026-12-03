<?php

namespace App\Domain\Roles;

/**
 * Full-privilege leadership role extending MarketerRole with team governance,
 * immutable audit trail visibility, and role-preview impersonation.
 */
class SuperAdminRole extends MarketerRole
{
    public function key(): string
    {
        return 'super_admin';
    }

    public function label(): string
    {
        return 'Super Admin';
    }

    public function badgeClasses(): string
    {
        return 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30';
    }

    public function permissions(): array
    {
        return array_values(array_unique(array_merge(parent::permissions(), [
            'users.manage',
            'audit.view',
            'roles.impersonate',
            'system.view',
            'system.manage',
        ])));
    }

    public function navigation(): array
    {
        return array_merge(parent::navigation(), [
            $this->navItem('Team Management', 'admin.users.index', ['admin.users.*'], null, self::GROUP_PLATFORM),
            $this->navItem('Audit Log', 'admin.audit.index', ['admin.audit.*'], null, self::GROUP_PLATFORM),
            $this->navItem('System & Webhooks', 'admin.system.index', ['admin.system.*'], null, self::GROUP_PLATFORM),
        ]);
    }

    public function defaultWidgetKeys(): array
    {
        return [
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
        ];
    }
}
