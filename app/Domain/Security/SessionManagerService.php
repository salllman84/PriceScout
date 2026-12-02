<?php

namespace App\Domain\Security;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Inspects and revokes Laravel database sessions for active device security control.
 * Gracefully degrades when non-database session drivers or test environments lack a sessions table.
 */
class SessionManagerService
{
    /**
     * @return Collection<int, object>
     */
    public function activeSessionsForUser(int $userId, ?string $currentSessionId = null): Collection
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return collect();
            }

            return DB::table('sessions')
                ->where('user_id', $userId)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(function (object $row) use ($currentSessionId): object {
                    return (object) [
                        'id' => (string) $row->id,
                        'ip_address' => (string) ($row->ip_address ?: 'Unknown IP'),
                        'device' => $this->summarizeUserAgent($row->user_agent ? (string) $row->user_agent : null),
                        'user_agent' => (string) ($row->user_agent ?: ''),
                        'last_active' => Carbon::createFromTimestamp((int) $row->last_activity),
                        'is_current' => $currentSessionId !== null && (string) $row->id === $currentSessionId,
                    ];
                });
        } catch (Throwable) {
            return collect();
        }
    }

    public function revokeOtherSessions(int $userId, string $currentSessionId): int
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return 0;
            }

            return (int) DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        } catch (Throwable) {
            return 0;
        }
    }

    public function revokeAllUserSessions(int $userId): int
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return 0;
            }

            return (int) DB::table('sessions')
                ->where('user_id', $userId)
                ->delete();
        } catch (Throwable) {
            return 0;
        }
    }

    private function summarizeUserAgent(?string $userAgent): string
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return 'Unknown Device';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Web Browser',
        };

        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Desktop',
        };

        return "{$browser} · {$os}";
    }
}
