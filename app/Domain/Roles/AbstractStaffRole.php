<?php

namespace App\Domain\Roles;

/**
 * Base abstract class encapsulating shared RBAC permission matching
 * and uniform sidebar navigation item construction across staff roles.
 */
abstract class AbstractStaffRole implements StaffRoleInterface
{
    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    public function canAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a uniform navigation descriptor for sidebar rendering.
     *
     * @param  list<string>  $activePatterns
     * @return array{
     *     label: string,
     *     route: string,
     *     active_patterns: list<string>,
     *     badge_key: ?string
     * }
     */
    protected function navItem(
        string $label,
        string $route,
        array $activePatterns,
        ?string $badgeKey = null,
    ): array {
        return [
            'label' => $label,
            'route' => $route,
            'active_patterns' => $activePatterns,
            'badge_key' => $badgeKey,
        ];
    }
}
