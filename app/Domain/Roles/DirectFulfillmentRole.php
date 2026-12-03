<?php

namespace App\Domain\Roles;

/**
 * Dedicated third independent branch extending AbstractStaffRole for first-party
 * cable fulfillment & stock operators (isolated from Editor/Marketer/SuperAdmin and Merchant).
 */
class DirectFulfillmentRole extends AbstractStaffRole
{
    public function key(): string
    {
        return 'fulfillment';
    }

    public function label(): string
    {
        return 'Fulfillment Ops';
    }

    public function badgeClasses(): string
    {
        return 'bg-violet-500/20 text-violet-300 border border-violet-400/30';
    }

    public function permissions(): array
    {
        return [
            'overview.view',
            'commerce.orders.view',
            'commerce.orders.manage',
            'commerce.stock.manage',
            'commerce.invoices.export',
        ];
    }

    public function navigation(): array
    {
        return [
            $this->navItem('Overview', 'admin.dashboard', ['admin.dashboard'], null, self::GROUP_COMMAND),
            $this->navItem('Direct Orders', 'admin.orders.index', ['admin.orders.*'], null, self::GROUP_IN_STORE),
            $this->navItem('Cable Inventory', 'admin.direct-products.index', ['admin.direct-products.*'], null, self::GROUP_IN_STORE),
        ];
    }

    public function defaultWidgetKeys(): array
    {
        return [
            'direct_commerce',
        ];
    }
}
