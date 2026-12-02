<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Records immutable append-only audit events for internal admin mutations.
 */
class AuditLogger
{
    /**
     * Append a new immutable audit record describing an admin mutation.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(
        ?User $actor,
        string $action,
        ?Model $target = null,
        ?array $before = null,
        ?array $after = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->bound('request') ? request() : null);

        $actorRole = 'system';
        if ($actor !== null) {
            $actorRole = $actor->isImpersonatingRole()
                ? $actor->role.':'.$actor->roleProfile()->key()
                : (string) $actor->role;
        }

        return AuditLog::query()->create([
            'user_id' => $actor?->id,
            'actor_email' => $actor?->email ?? 'system',
            'actor_role' => Str::limit($actorRole, 32, ''),
            'action' => Str::limit($action, 100, ''),
            'auditable_type' => $target !== null ? $target::class : null,
            'auditable_id' => $target?->getKey(),
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? Str::limit((string) $req->userAgent(), 500, '') : null,
            'created_at' => now(),
        ]);
    }
}
