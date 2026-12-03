<?php

namespace App\View\Components\Layout;

use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NotificationBell extends Component
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    public function render(): View
    {
        $user = auth()->user();

        return view(
            'components.layout.notification-bell',
            [
                'unreadCount' => $this
                    ->notificationService
                    ->unreadCount($user),

                'recentNotifications' => $this
                    ->notificationService
                    ->recent($user),
            ]
        );
    }
}
