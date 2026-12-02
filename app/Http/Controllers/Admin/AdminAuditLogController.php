<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Displays the immutable append-only audit trail for Super Admin review.
 */
class AdminAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $actorEmail = trim((string) $request->query('actor_email', ''));

        $logsQuery = AuditLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($action !== '') {
            $logsQuery->where('action', $action);
        }

        if ($actorEmail !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $actorEmail);
            $logsQuery->where('actor_email', 'like', '%'.$escaped.'%');
        }

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs', [
            'logs' => $logsQuery->paginate(25)->withQueryString(),
            'actions' => $actions,
            'activeAction' => $action,
            'actorEmail' => $actorEmail,
        ]);
    }
}
