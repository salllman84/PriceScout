<?php

namespace App\Http\Controllers\Admin;

use App\Domain\System\SystemDiagnosticsService;
use App\Domain\System\TelemetryPrunerService;
use App\Domain\Webhooks\WebhookDispatcherService;
use App\Http\Controllers\Controller;
use App\Models\WebhookEndpoint;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * DevOps & Platform Control Plane (/admin/system) exclusively for Super Admins:
 * diagnostics, granular cache flushing, batched telemetry pruning, and webhook endpoints.
 */
class AdminSystemController extends Controller
{
    public function index(SystemDiagnosticsService $diagnostics): View
    {
        return view('admin.system', [
            'diagnostics' => $diagnostics->gather(),
            'webhooks' => WebhookEndpoint::query()->latest()->get(),
            'providers' => WebhookEndpoint::PROVIDERS,
            'supportedEvents' => WebhookEndpoint::SUPPORTED_EVENTS,
        ]);
    }

    public function flushCache(
        Request $request,
        SystemDiagnosticsService $diagnostics,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $validScopes = array_merge(array_keys($diagnostics->cacheScopes()), ['all']);
        $validated = $request->validate([
            'scope' => ['required', 'string', Rule::in($validScopes)],
        ]);

        $scope = (string) $validated['scope'];
        $flushedKeys = $diagnostics->flushCacheScope($scope);

        $auditLogger->log(
            actor: $request->user(),
            action: 'system.cache_flushed',
            target: null,
            before: null,
            after: [
                'scope' => $scope,
                'keys' => $flushedKeys,
            ],
            request: $request,
        );

        return back()->with('admin_status', "Flushed cache scope \"{$scope}\" (".count($flushedKeys).' key(s)).');
    }

    public function pruneTelemetry(
        Request $request,
        TelemetryPrunerService $pruner,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        $days = (int) $validated['days'];
        $summary = $pruner->prune($days);

        $auditLogger->log(
            actor: $request->user(),
            action: 'system.telemetry_pruned',
            target: null,
            before: null,
            after: $summary,
            request: $request,
        );

        return back()->with(
            'admin_status',
            "Pruned {$summary['total']} aged telemetry rows older than {$summary['days']} days (audit_logs untouched)."
        );
    }

    public function storeWebhook(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'provider' => ['required', 'string', Rule::in(array_keys(WebhookEndpoint::PROVIDERS))],
            'url' => [
                'required',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (preg_match('/^https?:\/\//i', trim((string) $value)) !== 1) {
                        $fail('Webhook URL must start with http:// or https://');
                    }
                },
            ],
            'secret' => ['nullable', 'string', 'max:255'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(array_keys(WebhookEndpoint::SUPPORTED_EVENTS))],
        ]);

        $endpoint = WebhookEndpoint::query()->create([
            'name' => trim((string) $validated['name']),
            'provider' => $validated['provider'],
            'url' => trim((string) $validated['url']),
            'secret' => filled($validated['secret'] ?? null) ? trim((string) $validated['secret']) : null,
            'events' => array_values(array_unique($validated['events'])),
            'is_active' => true,
        ]);

        $auditLogger->log(
            actor: $request->user(),
            action: 'webhook.created',
            target: $endpoint,
            before: null,
            after: [
                'name' => $endpoint->name,
                'provider' => $endpoint->provider,
                'events' => $endpoint->events,
            ],
            request: $request,
        );

        return back()->with('admin_status', "Registered webhook \"{$endpoint->name}\".");
    }

    public function toggleWebhook(
        Request $request,
        WebhookEndpoint $webhook,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $before = ['is_active' => (bool) $webhook->is_active];
        $webhook->update(['is_active' => ! $webhook->is_active]);

        $auditLogger->log(
            actor: $request->user(),
            action: 'webhook.toggled',
            target: $webhook,
            before: $before,
            after: ['is_active' => (bool) $webhook->is_active],
            request: $request,
        );

        return back()->with('admin_status', "Webhook \"{$webhook->name}\" ".($webhook->is_active ? 'enabled' : 'paused').'.');
    }

    public function destroyWebhook(
        Request $request,
        WebhookEndpoint $webhook,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $snapshot = [
            'name' => $webhook->name,
            'provider' => $webhook->provider,
        ];
        $webhook->delete();

        $auditLogger->log(
            actor: $request->user(),
            action: 'webhook.deleted',
            target: null,
            before: $snapshot,
            after: null,
            request: $request,
        );

        return back()->with('admin_status', "Deleted webhook \"{$snapshot['name']}\".");
    }

    public function pingWebhook(
        Request $request,
        WebhookEndpoint $webhook,
        WebhookDispatcherService $dispatcher,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $result = $dispatcher->dispatchSingle($webhook, 'webhook.ping', [
            'triggered_by' => $request->user()?->email ?? 'super_admin',
            'summary' => "Test ping from PriceScout DevOps Control Plane to {$webhook->name}",
        ]);

        $auditLogger->log(
            actor: $request->user(),
            action: 'webhook.pinged',
            target: $webhook,
            before: null,
            after: $result,
            request: $request,
        );

        if ($result['ok']) {
            return back()->with('admin_status', "Test ping succeeded (HTTP {$result['status_code']}) for \"{$webhook->name}\".");
        }

        return back()->withErrors(['webhook' => "Test ping failed for \"{$webhook->name}\": ".($result['error'] ?? 'Unknown error')]);
    }
}
