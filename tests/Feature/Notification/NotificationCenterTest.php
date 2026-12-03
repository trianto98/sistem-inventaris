<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\NotificationService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\Feature\Database\DatabaseTestCase;

class NotificationCenterTest extends DatabaseTestCase
{
    protected function createNotification(
        User $user,
        string $title = 'Test notification',
        bool $read = false
    ): DatabaseNotification {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'account.approved',
            'data' => [
                'event' => 'account.approved',
                'title' => $title,
                'message' => 'Notification center testing.',
                'subject_type' => 'user',
                'subject_id' => $user->id,
            ],
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_guest_cannot_access_notifications(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));

        $this->patch(route('notifications.read-all'))
            ->assertRedirect(route('login'));

        $this->patch(route(
            'notifications.read',
            (string) Str::uuid()
        ))->assertRedirect(route('login'));
    }

    public function test_pending_user_cannot_access_notifications(): void
    {
        $user = $this->createUser('user', 'pending');

        $notification = $this->createNotification($user);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertRedirect(route('account.status'));

        $this->patch(route(
            'notifications.read',
            $notification->id
        ))->assertRedirect(route('account.status'));

        $this->patch(route('notifications.read-all'))
            ->assertRedirect(route('account.status'));

        $this->assertNull(
            $notification->fresh()->read_at
        );
    }

    public function test_all_active_roles_can_access_notifications(): void
    {
        foreach (['superadmin', 'admin', 'user'] as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route('notifications.index'))
                ->assertOk()
                ->assertViewIs('notifications.index')
                ->assertSee('id="notification-center"', false);
        }
    }

    public function test_notifications_are_isolated_by_user(): void
    {
        $user = $this->createUser();

        $otherUser = $this->createUser();

        $own = $this->createNotification(
            $user,
            'Own private notification'
        );

        $this->createNotification(
            $otherUser,
            'Other private notification'
        );

        $response = $this->actingAs($user)
            ->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('Own private notification')
            ->assertDontSee('Other private notification');

        $notifications = $response
            ->viewData('notifications');

        $this->assertSame(
            [$own->id],
            $notifications->getCollection()->modelKeys()
        );
    }

    public function test_notification_filters_work_correctly(): void
    {
        $user = $this->createUser();

        $unread = $this->createNotification(
            $user,
            'Unread notification'
        );

        $read = $this->createNotification(
            $user,
            'Read notification',
            true
        );

        $this->actingAs($user);

        $response = $this->get(route(
            'notifications.index',
            ['filter' => 'unread']
        ));

        $response->assertOk();

        $this->assertSame(
            [$unread->id],
            $response->viewData('notifications')
                ->getCollection()
                ->modelKeys()
        );

        $response = $this->get(route(
            'notifications.index',
            ['filter' => 'read']
        ));

        $response->assertOk();

        $this->assertSame(
            [$read->id],
            $response->viewData('notifications')
                ->getCollection()
                ->modelKeys()
        );

        $response = $this->get(route(
            'notifications.index',
            ['filter' => 'all']
        ));

        $response->assertOk();

        $this->assertSame(
            2,
            $response->viewData('notifications')->total()
        );
    }

    public function test_invalid_notification_filter_is_rejected(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->getJson(route(
                'notifications.index',
                ['filter' => 'invalid']
            ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filter');
    }

    public function test_notifications_are_paginated(): void
    {
        $user = $this->createUser();

        for ($i = 1; $i <= 13; $i++) {
            $this->createNotification(
                $user,
                'Notification '.$i
            );
        }

        $this->actingAs($user);

        $response = $this->get(route(
            'notifications.index',
            ['filter' => 'unread']
        ));

        $response->assertOk();

        $notifications = $response
            ->viewData('notifications');

        $this->assertSame(13, $notifications->total());

        $this->assertCount(10, $notifications->items());

        $this->assertSame(2, $notifications->lastPage());

        $this->assertStringContainsString(
            'filter=unread',
            $notifications->nextPageUrl()
        );

        $response = $this->get(route(
            'notifications.index',
            [
                'filter' => 'unread',
                'page' => 2,
            ]
        ));

        $response->assertOk();

        $this->assertCount(
            3,
            $response->viewData('notifications')->items()
        );
    }

    public function test_recent_notifications_are_limited_and_ordered(): void
    {
        $user = $this->createUser();

        $baseTime = now()->subMinutes(20);

        $notifications = collect();

        for ($i = 1; $i <= 8; $i++) {
            $notification = $this->createNotification(
                $user,
                'Recent notification '.$i
            );

            $notification->created_at = $baseTime
                ->copy()
                ->addMinutes($i);

            $notification->save();

            $notifications->push($notification);
        }

        $recent = app(NotificationService::class)
            ->recent($user);

        $this->assertCount(5, $recent);

        $this->assertSame(
            $notifications->last()->id,
            $recent->first()->id
        );

        $this->assertSame(
            $notifications[3]->id,
            $recent->last()->id
        );
    }

    public function test_unread_counter_only_counts_own_notifications(): void
    {
        $user = $this->createUser();

        $otherUser = $this->createUser();

        $this->createNotification($user);
        $this->createNotification($user);

        $this->createNotification(
            $user,
            'Already read',
            true
        );

        $this->createNotification($otherUser);

        $this->assertSame(
            2,
            app(NotificationService::class)
                ->unreadCount($user)
        );

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'aria-label="Notifikasi, 2 belum dibaca"',
                false
            )
            ->assertSee(
                'id="notification-unread-count"',
                false
            );
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = $this->createUser();

        $notification = $this->createNotification($user);

        $this->assertNull($notification->read_at);

        $this->actingAs($user)
            ->patch(route(
                'notifications.read',
                $notification->id
            ))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success');

        $this->assertNotNull(
            $notification->fresh()->read_at
        );

        $this->assertSame(
            0,
            $user->unreadNotifications()->count()
        );
    }

    public function test_marking_read_notification_again_preserves_timestamp(): void
    {
        $this->freezeTime();

        try {
            $user = $this->createUser();

            $notification = $this->createNotification(
                $user,
                'Already read',
                true
            );

            $originalReadAt = $notification
                ->fresh()
                ->read_at
                ->toDateTimeString();

            $this->travel(5)->minutes();

            $this->actingAs($user)
                ->patch(route(
                    'notifications.read',
                    $notification->id
                ))
                ->assertRedirect(route('notifications.index'));

            $this->assertSame(
                $originalReadAt,
                $notification->fresh()
                    ->read_at
                    ->toDateTimeString()
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_other_user_notification_cannot_be_marked_as_read(): void
    {
        $owner = $this->createUser();

        $notification = $this->createNotification($owner);

        foreach (['user', 'admin', 'superadmin'] as $role) {
            $actor = $this->createUser($role);

            $this->actingAs($actor)
                ->patch(route(
                    'notifications.read',
                    $notification->id
                ))
                ->assertNotFound();

            $this->assertNull(
                $notification->fresh()->read_at
            );
        }
    }

    public function test_mark_all_as_read_only_updates_own_notifications(): void
    {
        $user = $this->createUser();

        $otherUser = $this->createUser();

        $first = $this->createNotification($user);
        $second = $this->createNotification($user);

        $alreadyRead = $this->createNotification(
            $user,
            'Already read',
            true
        );

        $originalReadAt = $alreadyRead
            ->fresh()
            ->read_at
            ->toDateTimeString();

        $other = $this->createNotification($otherUser);

        $this->actingAs($user)
            ->patch(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($first->fresh()->read_at);

        $this->assertNotNull($second->fresh()->read_at);

        $this->assertNull($other->fresh()->read_at);

        $this->assertSame(
            $originalReadAt,
            $alreadyRead->fresh()
                ->read_at
                ->toDateTimeString()
        );

        $this->assertSame(
            0,
            $user->unreadNotifications()->count()
        );

        $this->assertSame(
            1,
            $otherUser->unreadNotifications()->count()
        );
    }

    public function test_invalid_and_unknown_notification_ids_are_rejected(): void
    {
        $user = $this->createUser();

        $this->actingAs($user);

        $this->patch('/notifications/not-a-uuid/read')
            ->assertNotFound();

        $this->patch(route(
            'notifications.read',
            (string) Str::uuid()
        ))->assertNotFound();
    }

    public function test_get_requests_do_not_mark_notifications_as_read(): void
    {
        $user = $this->createUser();

        $notification = $this->createNotification($user);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->get(route('notifications.index'))
            ->assertOk();

        $this->get(route(
            'notifications.read',
            $notification->id
        ))->assertStatus(405);

        $this->get(route('notifications.read-all'))
            ->assertStatus(405);

        $this->assertNull(
            $notification->fresh()->read_at
        );
    }

    public function test_notification_content_is_escaped(): void
    {
        $user = $this->createUser();

        $title = '<script>alert("notification")</script>';

        $this->createNotification($user, $title);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($title)
            ->assertDontSee($title, false);
    }

    public function test_empty_notifications_are_handled_correctly(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertDontSee(
                'id="notification-unread-count"',
                false
            );
    }

    public function test_existing_system_notification_is_displayed(): void
    {
        $user = $this->createUser();

        $user->notify(new SystemNotification(
            event: 'account.approved',
            title: 'Registrasi Disetujui',
            message: 'Akun kamu telah disetujui.',
            subjectType: 'user',
            subjectId: $user->id,
        ));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Registrasi Disetujui')
            ->assertSee('Akun kamu telah disetujui.');

        $this->assertSame(
            1,
            $user->unreadNotifications()->count()
        );
    }
}
