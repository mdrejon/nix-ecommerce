<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $notifications = $user->notifications()
            ->latest('created_at')
            ->paginate(20)
            ->through(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'data' => $n->data,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ]);

        $page = $request->is('vendor', 'vendor/*')
            ? 'Vendor/Notifications/Index'
            : 'Admin/Notifications/Index';

        return Inertia::render($page, [
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function ajaxList(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $items = $user->notifications()
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'data' => $n->data,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    public function markAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $id = $request->input('id');
        if (is_string($id) && $id !== '') {
            $user->unreadNotifications()->where('id', $id)->update(['read_at' => now()]);
        } else {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'unread_count' => $user->unreadNotifications()->count(),
            ]);
        }

        return back()->with('success', __('Notifications marked as read.'));
    }
}
