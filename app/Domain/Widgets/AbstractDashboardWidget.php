<?php

namespace App\Domain\Widgets;

use App\Domain\Roles\StaffRoleInterface;

/**
 * Abstract base class encapsulating role authorization checks for dashboard widgets.
 */
abstract class AbstractDashboardWidget implements DashboardWidgetInterface
{
    public function isAuthorizedFor(StaffRoleInterface $role): bool
    {
        return $role->can($this->requiredPermission());
    }
}
