<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\User;
use App\Services\AdminNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class NotificationController extends Controller
{
    public function __construct(
        private readonly AdminNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $this->notifications->syncDueFollowupsFor($user);

        $filter = (string) $request->query('filter', 'all');
        $type = (string) $request->query('type', '');

        $items = AdminNotification::query()
            ->forUser($user->id)
            ->when($filter === 'unread', static fn ($q) => $q->unread())
            ->when($type !== '', static fn ($q) => $q->where('type', $type))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $unreadCount = AdminNotification::query()->forUser($user->id)->unread()->count();

        return view('admin.notifications.index', [
            'notifications' => $items,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
            'type' => $type,
        ]);
    }

    public function poll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->notifications->syncDueFollowupsFor($user);

        $unreadCount = AdminNotification::query()
            ->forUser($user->id)
            ->unread()
            ->count();

        $latest = AdminNotification::query()
            ->forUser($user->id)
            ->latest('id')
            ->limit(12)
            ->get();

        return response()->json([
            'unread_count' => $unreadCount,
            'latest_id' => $latest->first()?->id ?? 0,
            'items' => $latest->map(static fn (AdminNotification $n): array => $n->toApiPayload())->values()->all(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function markRead(Request $request, AdminNotification $notification): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'unread_count' => AdminNotification::query()->forUser($user->id)->unread()->count(),
            ]);
        }

        if ($notification->action_url && str_starts_with($notification->action_url, url('/'))) {
            return redirect($notification->action_url);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        AdminNotification::query()
            ->forUser($user->id)
            ->unread()
            ->update(['read_at' => now()]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }

    public function destroy(Request $request, AdminNotification $notification): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        $notification->delete();

        return back()->with('success', 'تم حذف الإشعار بنجاح.');
    }
}
