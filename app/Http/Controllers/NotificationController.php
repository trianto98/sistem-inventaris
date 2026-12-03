<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(
        Request $request,
        NotificationService $notificationService
    ): View {
        $validated = $request->validate([
            'filter' => [
                'nullable',
                'string',
                'in:all,unread,read',
            ],
        ]);

        $user = $request->user();

        $filter = $validated['filter'] ?? 'all';

        return view('notifications.index', [
            'notifications' => $notificationService
                ->paginate($user, $filter),

            'unreadCount' => $notificationService
                ->unreadCount($user),

            'filter' => $filter,
        ]);
    }

    public function markAsRead(
        Request $request,
        string $notification,
        NotificationService $notificationService
    ): RedirectResponse {
        $notificationService->markAsRead(
            $request->user(),
            $notification
        );

        return redirect()
            ->route('notifications.index')
            ->with(
                'success',
                'Notifikasi telah ditandai sebagai dibaca.'
            );
    }

    public function markAllAsRead(
        Request $request,
        NotificationService $notificationService
    ): RedirectResponse {
        $notificationService->markAllAsRead(
            $request->user()
        );

        return redirect()
            ->route('notifications.index')
            ->with(
                'success',
                'Semua notifikasi telah ditandai sebagai dibaca.'
            );
    }
}
