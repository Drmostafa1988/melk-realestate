<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $actorId = $request->query('actor_id');
        $ip = trim((string) $request->query('ip', ''));
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $logs = AuditLog::query()
            ->with('actor:id,name,email')
            ->when($action !== '', static fn ($q) => $q->where('action', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $action).'%'))
            ->when(is_numeric($actorId) && (int) $actorId > 0, static fn ($q) => $q->where('actor_id', (int) $actorId))
            ->when($ip !== '', static fn ($q) => $q->where('ip_address', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $ip).'%'))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1, static fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1, static fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actors' => User::query()->orderBy('name')->get(['id', 'name']),
            'actionFilter' => $action,
            'filters' => $request->only(['action', 'actor_id', 'ip', 'date_from', 'date_to']),
        ]);
    }
}
