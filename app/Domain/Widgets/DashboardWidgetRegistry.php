<?php

namespace App\Domain\Widgets;

use App\Domain\Roles\StaffRoleInterface;

/**
 * Central registry returning authorized dashboard widgets sorted by display priority.
 */
class DashboardWidgetRegistry
{
    /**
     * @var list<DashboardWidgetInterface>
     */
    private array $widgets = [];

    public function register(DashboardWidgetInterface $widget): void
    {
        $this->widgets[$widget->key()] = $widget;
    }

    /**
     * @return list<DashboardWidgetInterface>
     */
    public function all(): array
    {
        $list = array_values($this->widgets);
        usort($list, fn (DashboardWidgetInterface $a, DashboardWidgetInterface $b): int => $a->priority() <=> $b->priority());

        return $list;
    }

    /**
     * Filter registered widgets to those permitted for the given role profile,
     * optionally scoped to a single workspace domain ('in_store' | 'out_store' | 'platform').
     *
     * @return list<DashboardWidgetInterface>
     */
    public function forRole(StaffRoleInterface $role, ?string $domain = null): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (DashboardWidgetInterface $widget): bool => $widget->isAuthorizedFor($role)
                && ($domain === null || $domain === 'all' || $widget->domain() === $domain)
        ));
    }

    /**
     * Ordered domain keys containing at least one authorized widget for the role.
     *
     * @return list<string>
     */
    public function availableDomainsForRole(StaffRoleInterface $role): array
    {
        $order = [
            DashboardWidgetInterface::DOMAIN_IN_STORE,
            DashboardWidgetInterface::DOMAIN_OUT_STORE,
            DashboardWidgetInterface::DOMAIN_PLATFORM,
        ];

        $authorized = $this->forRole($role);
        $present = [];
        foreach ($order as $domain) {
            foreach ($authorized as $widget) {
                if ($widget->domain() === $domain) {
                    $present[] = $domain;
                    break;
                }
            }
        }

        return $present;
    }
}
