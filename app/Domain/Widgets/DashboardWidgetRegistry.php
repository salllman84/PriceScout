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
     * Filter registered widgets to those permitted for the given role profile.
     *
     * @return list<DashboardWidgetInterface>
     */
    public function forRole(StaffRoleInterface $role): array
    {
        $authorized = array_values(array_filter(
            $this->all(),
            fn (DashboardWidgetInterface $widget): bool => $widget->isAuthorizedFor($role)
        ));

        return $authorized;
    }
}
