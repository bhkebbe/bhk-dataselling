<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Show all notifications.
     */
    public function index(Request $request): View
    {
        $routePrefix = $this->notificationRoutePrefix($request);

        $dashboardRoute = $routePrefix === ''
            ? 'dashboard'
            : $routePrefix . 'dashboard';

        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact(
            'notifications',
            'routePrefix',
            'dashboardRoute'
        ));
    }

    /**
     * Mark one notification as read.
     */
    public function read(
        Request $request,
        string $id
    ): RedirectResponse {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return redirect()->route(
            $this->notificationRoutePrefix($request) . 'notifications'
        );
    }

    /**
     * Mark all notifications as read.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return redirect()
            ->route($this->notificationRoutePrefix($request) . 'notifications')
            ->with('success', 'All notifications marked as read.');
    }

    /**
     * Delete one notification.
     */
    public function destroy(
        Request $request,
        string $id
    ): RedirectResponse {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->delete();

        return redirect()
            ->route($this->notificationRoutePrefix($request) . 'notifications')
            ->with('success', 'Notification deleted.');
    }

    /**
     * Resolve the notification route namespace for the active portal.
     */
    private function notificationRoutePrefix(Request $request): string
    {
        if ($request->routeIs('admin.*')) {
            return 'admin.';
        }

        if ($request->routeIs('agent.*')) {
            return 'agent.';
        }

        return '';
    }
}