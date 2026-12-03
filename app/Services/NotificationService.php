<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class NotificationService
{
    public function unreadCount(User $user): int
    {
        $this->ensureActiveAccount($user);

        return $user->unreadNotifications()->count();
    }

    public function recent(User $user): Collection
    {
        $this->ensureActiveAccount($user);

        return $user->notifications()
            ->reorder()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    public function paginate(
        User $user,
        string $filter = 'all'
    ): LengthAwarePaginator {
        $this->ensureActiveAccount($user);

        abort_unless(
            in_array(
                $filter,
                ['all', 'unread', 'read'],
                true
            ),
            422
        );

        $query = $user->notifications();

        match ($filter) {
            'unread' => $query->whereNull('read_at'),
            'read' => $query->whereNotNull('read_at'),
            default => null,
        };

        return $query
            ->reorder()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function markAsRead(
        User $user,
        string $notificationId
    ): void {
        $this->ensureActiveAccount($user);

        $notification = $user->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $user->notifications()
            ->whereKey($notification->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);
    }

    public function markAllAsRead(User $user): int
    {
        $this->ensureActiveAccount($user);

        return $user->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);
    }

    protected function ensureActiveAccount(
        User $user
    ): void {
        abort_unless(
            $user->isActive(),
            403
        );
    }
}
