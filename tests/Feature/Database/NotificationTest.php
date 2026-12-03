<?php

namespace Tests\Feature\Database;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Notifications\SystemNotification;

class NotificationTest extends DatabaseTestCase
{
    public function test_notification_can_be_created(): void
    {
        $user = $this->createUser();

        $user->notify(new SystemNotification(
            event: 'account.approved',
            title: 'Akun Disetujui',
            message: 'Akun telah aktif.',
        ));

        $this->assertSame(
            1,
            $user->unreadNotifications()->count()
        );

        $notification = $user->notifications()
            ->firstOrFail();

        $this->assertSame(
            'account.approved',
            $notification->type
        );

        $this->assertSame(
            'Akun Disetujui',
            $notification->data['title']
        );
    }

    public function test_notification_can_be_marked_as_read(): void
    {
        $user = $this->createUser();

        $user->notify(new SystemNotification(
            event: 'system.test',
            title: 'Testing',
            message: 'Testing notification.',
        ));

        $user->unreadNotifications()
            ->firstOrFail()
            ->markAsRead();

        $this->assertSame(
            0,
            $user->unreadNotifications()->count()
        );

        $this->assertSame(
            1,
            $user->readNotifications()->count()
        );
    }

    public function test_notifications_are_isolated_by_user(): void
    {
        $firstUser = $this->createUser();

        $secondUser = $this->createUser();

        $firstUser->notify(new SystemNotification(
            event: 'system.test',
            title: 'Private Notification',
            message: 'Only for the first user.',
        ));

        $this->assertSame(
            1,
            $firstUser->notifications()->count()
        );

        $this->assertSame(
            0,
            $secondUser->notifications()->count()
        );
    }

    public function test_activity_log_json_casting(): void
    {
        $admin = $this->createUser('admin');

        $item = Item::firstOrFail();

        $log = $admin->activityLogs()->make([
            'module' => 'inventory',
            'action' => 'updated',
            'description' => 'Testing update barang.',
            'old_values' => [
                'name' => 'Old Name',
            ],
            'new_values' => [
                'name' => 'New Name',
            ],
            'occurred_at' => now(),
        ]);

        $log->subject()->associate($item);

        $log->save();

        $log->refresh();

        $this->assertSame(
            'Old Name',
            $log->old_values['name']
        );

        $this->assertSame(
            'New Name',
            $log->new_values['name']
        );

        $this->assertSame(
            $item->id,
            $log->subject->id
        );

        $this->assertInstanceOf(
            Item::class,
            $log->subject
        );
    }

    public function test_invalid_activity_subject_is_rejected(): void
    {
        $this->assertDatabaseError(
            '23514',
            fn () => ActivityLog::create([
                'module' => 'inventory',
                'action' => 'test',
                'description' => 'Invalid subject.',
                'subject_type' => Item::class,
                'subject_id' => null,
            ])
        );
    }
}
