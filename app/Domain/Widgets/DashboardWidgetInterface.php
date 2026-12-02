<?php

namespace App\Domain\Widgets;

use App\Domain\Roles\StaffRoleInterface;

/**
 * Contract for modular, permission-gated dashboard widgets rendered on /admin.
 */
interface DashboardWidgetInterface
{
    public function key(): string;

    public function title(): string;

    public function requiredPermission(): string;

    public function priority(): int;

    public function isAuthorizedFor(StaffRoleInterface $role): bool;

    /**
     * Resolve widget-specific metrics and records for rendering.
     *
     * @return array<string, mixed>
     */
    public function resolveData(): array;

    public function view(): string;
}
