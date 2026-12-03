<?php

namespace App\Domain\Roles;

/**
 * Base abstract class encapsulating shared RBAC permission matching
 * and uniform sidebar navigation item construction across staff roles.
 */
abstract class AbstractStaffRole implements StaffRoleInterface
{
    public const GROUP_COMMAND = 'command';

    public const GROUP_IN_STORE = 'in_store';

    public const GROUP_OUT_STORE = 'out_store';

    public const GROUP_PLATFORM = 'platform';

    /**
     * @var array<string, string>
     */
    public const NAV_GROUPS = [
        self::GROUP_COMMAND => 'Command Center',
        self::GROUP_IN_STORE => 'In-Store (Our Cables)',
        self::GROUP_OUT_STORE => 'Out-Store (External Stores)',
        self::GROUP_PLATFORM => 'Growth & Platform',
    ];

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
     *     badge_key: ?string,
     *     group: string
     * }
     */
    protected function navItem(
        string $label,
        string $route,
        array $activePatterns,
        ?string $badgeKey = null,
        string $group = self::GROUP_COMMAND,
    ): array {
        return [
            'label' => $label,
            'route' => $route,
            'active_patterns' => $activePatterns,
            'badge_key' => $badgeKey,
            'group' => $group,
        ];
    }

    public function groupedNavigation(): array
    {
        $items = $this->navigation();
        $grouped = [];

        foreach (self::NAV_GROUPS as $groupKey => $groupLabel) {
            $matching = array_values(array_filter(
                $items,
                fn (array $item): bool => ($item['group'] ?? self::GROUP_COMMAND) === $groupKey
            ));

            if ($matching !== []) {
                $grouped[] = [
                    'key' => $groupKey,
                    'label' => $groupLabel,
                    'items' => $matching,
                ];
            }
        }

        // Preserve any custom portal groups (e.g. Merchant partner portal) cleanly
        $knownKeys = array_keys(self::NAV_GROUPS);
        $extra = array_values(array_filter(
            $items,
            fn (array $item): bool => ! in_array($item['group'] ?? self::GROUP_COMMAND, $knownKeys, true)
        ));
        if ($extra !== []) {
            $grouped[] = [
                'key' => 'portal',
                'label' => $this->label(),
                'items' => $extra,
            ];
        }

        return $grouped;
    }
}
