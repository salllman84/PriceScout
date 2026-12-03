<?php

namespace App\Domain\Widgets;

use App\Domain\Roles\StaffRoleInterface;

/**
 * Contract for modular, permission-gated dashboard widgets rendered on /admin.
 */
interface DashboardWidgetInterface
{
    public const DOMAIN_IN_STORE = 'in_store';

    public const DOMAIN_OUT_STORE = 'out_store';

    public const DOMAIN_PLATFORM = 'platform';

    public function key(): string;

    public function title(): string;

    public function requiredPermission(): string;

    public function priority(): int;

    public function domain(): string;

    public function isAuthorizedFor(StaffRoleInterface $role): bool;

    /**
     * Resolve widget-specific metrics and records for rendering.
     *
     * @return array<string, mixed>
     */
    public function resolveData(): array;

    public function view(): string;
}
