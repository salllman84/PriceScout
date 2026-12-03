<?php

namespace App\Domain\Roles;

/**
 * Contract defining capabilities, sidebar navigation, badge styling,
 * and default dashboard widgets for any internal PriceScout staff role.
 */
interface StaffRoleInterface
{
    public function key(): string;

    public function label(): string;

    public function badgeClasses(): string;

    /**
     * @return list<string>
     */
    public function permissions(): array;

    public function can(string $permission): bool;

    /**
     * @param  list<string>  $permissions
     */
    public function canAny(array $permissions): bool;

    /**
     * @return list<array{
     *     label: string,
     *     route: string,
     *     active_patterns: list<string>,
     *     badge_key: ?string,
     *     group: string
     * }>
     */
    public function navigation(): array;

    /**
     * Navigation items organized into non-empty workspace groups.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     items: list<array{
     *         label: string,
     *         route: string,
     *         active_patterns: list<string>,
     *         badge_key: ?string,
     *         group: string
     *     }>
     * }>
     */
    public function groupedNavigation(): array;

    /**
     * @return list<string>
     */
    public function defaultWidgetKeys(): array;
}
