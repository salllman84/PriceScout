<?php

namespace App\Domain\Widgets;

use App\Models\AuditLog;

/**
 * Displays the latest 6 immutable audit events for Super Admin governance visibility.
 */
class RecentAuditActivityWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'recent_audit_activity';
    }

    public function title(): string
    {
        return 'Recent Audit Activity';
    }

    public function requiredPermission(): string
    {
        return 'audit.view';
    }

    public function priority(): int
    {
        return 50;
    }

    public function domain(): string
    {
        return self::DOMAIN_PLATFORM;
    }

    public function resolveData(): array
    {
        $logs = AuditLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return [
            'logs' => $logs,
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.recent-audit-activity';
    }
}
