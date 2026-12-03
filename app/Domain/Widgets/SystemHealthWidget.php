<?php

namespace App\Domain\Widgets;

use App\Domain\System\SystemDiagnosticsService;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * 9th polymorphic Open/Closed dashboard widget exposing runtime health,
 * total tracked DB rows, and active outbound webhook count to Super Admins.
 */
class SystemHealthWidget extends AbstractDashboardWidget
{
    public function __construct(
        private readonly SystemDiagnosticsService $diagnostics,
    ) {}

    public function key(): string
    {
        return 'system_health';
    }

    public function title(): string
    {
        return 'System Health & Webhooks';
    }

    public function requiredPermission(): string
    {
        return 'system.view';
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
        $stats = $this->diagnostics->gather();

        $activeWebhooks = 0;
        $failingWebhooks = 0;

        try {
            if (Schema::hasTable('webhook_endpoints')) {
                $activeWebhooks = WebhookEndpoint::query()->where('is_active', true)->count();
                $failingWebhooks = WebhookEndpoint::query()
                    ->where('is_active', true)
                    ->whereNotNull('last_error')
                    ->count();
            }
        } catch (Throwable) {
            // Safe fallback
        }

        return [
            'php_version' => $stats['php_version'],
            'laravel_version' => $stats['laravel_version'],
            'db_driver' => $stats['db_driver'],
            'db_tls_enabled' => $stats['db_tls_enabled'],
            'opcache_enabled' => $stats['opcache_enabled'],
            'git_sha' => $stats['git_sha'],
            'total_tracked_rows' => $stats['total_tracked_rows'],
            'active_webhooks' => $activeWebhooks,
            'failing_webhooks' => $failingWebhooks,
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.system-health';
    }
}
