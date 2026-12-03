<?php

namespace Tests\Feature\Dashboard;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\User;
use App\Notifications\SystemNotification;
use DOMDocument;
use DOMXPath;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Feature\Database\DatabaseTestCase;

class AccountApprovalLayoutTest extends DatabaseTestCase
{
    public function test_administrators_can_view_shared_application_layout(): void
    {
        foreach (['admin', 'superadmin'] as $role) {
            $administrator = $this->createUser($role);

            $this->actingAs($administrator)
                ->get(route('admin.account-approvals.index'))
                ->assertOk()
                ->assertViewIs('admin.account-approvals.index')
                ->assertSee('id="app-sidebar"', false)
                ->assertSee('id="app-navbar"', false)
                ->assertSee('id="notification-dropdown"', false)
                ->assertSee('id="profile-dropdown"', false)
                ->assertSee('id="account-approval-page"', false)
                ->assertSee('id="main-content"', false)
                ->assertSee($administrator->email);
        }
    }

    public function test_account_approval_sidebar_navigation_is_active(): void
    {
        $administrator = $this->createUser('admin');

        $response = $this->actingAs($administrator)
            ->get(route('admin.account-approvals.index'));

        $response->assertOk();

        $document = new DOMDocument;

        @$document->loadHTML($response->getContent());

        $xpath = new DOMXPath($document);

        $links = $xpath->query(
            '//*[@id="app-sidebar"]//a[@aria-current="page"]'
        );

        $this->assertCount(1, $links);

        $this->assertSame(
            route('admin.account-approvals.index'),
            $links->item(0)->getAttribute('href')
        );
    }

    public function test_account_approval_notification_bell_is_personal(): void
    {
        $administrator = $this->createUser('admin');

        $otherAdministrator = $this->createUser(
            'superadmin'
        );

        $administrator->notify(new SystemNotification(
            event: 'account.registered',
            title: 'Personal approval notification',
            message: 'Personal notification message.',
        ));

        $otherAdministrator->notify(new SystemNotification(
            event: 'account.registered',
            title: 'Private notification of another administrator',
            message: 'Private notification message.',
        ));

        $this->actingAs($administrator)
            ->get(route('admin.account-approvals.index'))
            ->assertOk()
            ->assertSee('Personal approval notification')
            ->assertDontSee(
                'Private notification of another administrator'
            )
            ->assertSee(
                'aria-label="Notifikasi, 1 belum dibaca"',
                false
            );

        $this->assertSame(
            1,
            $administrator->unreadNotifications()->count()
        );
    }

    public function test_pending_approval_form_retains_secure_action_fields(): void
    {
        $administrator = $this->createUser('admin');

        $pendingUser = $this->createUser(
            'user',
            'pending'
        );

        $response = $this->actingAs($administrator)
            ->get(route('admin.account-approvals.index'));

        $response->assertOk();

        $document = new DOMDocument;

        @$document->loadHTML($response->getContent());

        $xpath = new DOMXPath($document);

        $formId = 'approval-form-'.$pendingUser->id;

        $forms = $xpath->query(
            '//form[@id="'.$formId.'"]'
        );

        $this->assertCount(1, $forms);

        $form = $forms->item(0);

        $this->assertSame(
            'POST',
            strtoupper($form->getAttribute('method'))
        );

        $this->assertSame(
            route(
                'admin.account-approvals.update',
                $pendingUser
            ),
            $form->getAttribute('action')
        );

        $this->assertCount(
            1,
            $xpath->query(
                './/input[@name="_token"]',
                $form
            )
        );

        $this->assertCount(
            1,
            $xpath->query(
                './/input[@name="_method" and @value="PATCH"]',
                $form
            )
        );

        foreach (['approved', 'rejected'] as $decision) {
            $this->assertCount(
                1,
                $xpath->query(
                    './/button[@type="submit"'
                    .' and @name="decision"'
                    .' and @value="'.$decision.'"'
                    .' and @data-confirm]',
                    $form
                )
            );
        }

        $this->assertCount(
            1,
            $xpath->query(
                './/textarea[@name="notes" and @maxlength="1000"]',
                $form
            )
        );
    }

    public function test_processed_accounts_do_not_render_approval_forms(): void
    {
        $administrator = $this->createUser('admin');

        $activeUser = $this->createUser(
            'user',
            'active'
        );

        $rejectedUser = $this->createUser(
            'user',
            'rejected'
        );

        $rejectedUser->rejection_reason =
            'Registration was rejected.';

        $rejectedUser->save();

        $this->actingAs($administrator);

        $this->get(route(
            'admin.account-approvals.index',
            ['status' => 'active']
        ))
            ->assertOk()
            ->assertSee($activeUser->email)
            ->assertDontSee(
                'id="approval-form-'.$activeUser->id.'"',
                false
            );

        $this->get(route(
            'admin.account-approvals.index',
            ['status' => 'rejected']
        ))
            ->assertOk()
            ->assertSee($rejectedUser->email)
            ->assertSee('Registration was rejected.')
            ->assertDontSee(
                'id="approval-form-'.$rejectedUser->id.'"',
                false
            );
    }

    public function test_registration_information_is_escaped(): void
    {
        $administrator = $this->createUser('admin');

        $pendingUser = $this->createUser(
            'user',
            'pending'
        );

        $unsafeName = '<script>alert("approval")</script>';

        $pendingUser->name = $unsafeName;

        $pendingUser->save();

        $this->actingAs($administrator)
            ->get(route('admin.account-approvals.index'))
            ->assertOk()
            ->assertSee($unsafeName)
            ->assertDontSee($unsafeName, false);
    }

    public function test_approval_statistics_and_empty_state_are_rendered(): void
    {
        $administrator = $this->createUser('admin');

        $this->actingAs($administrator)
            ->get(route(
                'admin.account-approvals.index',
                [
                    'status' => 'pending',
                    'search' => 'nonexistent-registration-123456',
                ]
            ))
            ->assertOk()
            ->assertSee('id="approval-stat-pending"', false)
            ->assertSee('id="approval-stat-active"', false)
            ->assertSee('id="approval-stat-rejected"', false)
            ->assertSee('Tidak ada data pengguna')
            ->assertSee('nonexistent-registration-123456');
    }

    public function test_viewing_account_approvals_does_not_modify_data(): void
    {
        $administrator = $this->createUser('admin');

        $pendingUser = $this->createUser(
            'user',
            'pending'
        );

        $before = [
            'users' => User::count(),
            'pending_users' => User::where(
                'status',
                'pending'
            )->count(),
            'approvals' => Approval::count(),
            'notifications' => DatabaseNotification::count(),
            'activity_logs' => ActivityLog::count(),
        ];

        $this->actingAs($administrator)
            ->get(route('admin.account-approvals.index'))
            ->assertOk();

        $after = [
            'users' => User::count(),
            'pending_users' => User::where(
                'status',
                'pending'
            )->count(),
            'approvals' => Approval::count(),
            'notifications' => DatabaseNotification::count(),
            'activity_logs' => ActivityLog::count(),
        ];

        $this->assertSame($before, $after);

        $this->assertSame(
            'pending',
            $pendingUser->fresh()->status
        );

        $this->assertNull(
            $pendingUser->fresh()->approved_at
        );
    }

    public function test_regular_user_cannot_access_integrated_approval_page(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('admin.account-approvals.index'))
            ->assertForbidden();
    }
}
