<?php

namespace App\Domain\Roles;

/**
 * Multi-tenant B2B Merchant Partner role branching directly off AbstractStaffRole
 * (separate from EditorRole -> MarketerRole -> SuperAdminRole internal staff hierarchy).
 */
class MerchantRole extends AbstractStaffRole
{
    public function key(): string
    {
        return 'merchant';
    }

    public function label(): string
    {
        return 'Merchant Partner';
    }

    public function badgeClasses(): string
    {
        return 'bg-teal-500/20 text-teal-300 border border-teal-400/30';
    }

    public function permissions(): array
    {
        return [
            'partner.overview',
            'partner.analytics',
            'partner.statement',
            'partner.profile',
            'partner.reports',
        ];
    }

    public function navigation(): array
    {
        return [
            $this->navItem('Partner Overview', 'partner.overview', ['partner.overview'], null, 'partner'),
            $this->navItem('Traffic & Statements', 'partner.analytics', ['partner.analytics', 'partner.statement'], null, 'partner'),
            $this->navItem('Store Profile', 'partner.profile', ['partner.profile*'], null, 'partner'),
            $this->navItem('Price Disputes', 'partner.reports', ['partner.reports*'], 'open_partner_reports', 'partner'),
        ];
    }

    public function defaultWidgetKeys(): array
    {
        return [];
    }
}
