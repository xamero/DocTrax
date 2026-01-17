<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * Get all notifications for the authenticated user.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $user = $request->user();

        $notifications = Notification::where('user_id', $user->id)
            ->with(['document.route', 'document.currentOffice', 'document.originOffice'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        // If it's an AJAX request (for the bell dropdown), return JSON
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($notifications);
        }

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * Get unread count for the authenticated user.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();

        $count = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        // Ensure the notification belongs to the user
        if ($notification->user_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $notification->markAsRead();

        // If it's an Inertia request, redirect back
        if ($request->header('X-Inertia')) {
            return redirect()->back();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read for the authenticated user.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        // If it's an Inertia request, redirect back
        if ($request->header('X-Inertia')) {
            return redirect()->back();
        }

        return response()->json(['success' => true]);
    }
}
