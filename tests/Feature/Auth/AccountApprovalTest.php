<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\Approval;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\Feature\Database\DatabaseTestCase;

class AccountApprovalTest extends DatabaseTestCase
{
    public function test_guest_cannot_access_approval_page(): void
    {
        $this->get(route('admin.account-approvals.index'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_approve_account(): void
    {
        $target = $this->createUser('user', 'pending');

        $this->patch(
            route('admin.account-approvals.update', $target),
            ['decision' => 'approved']
        )->assertRedirect(route('login'));

        $this->assertSame('pending', $target->fresh()->status);

        $this->assertDatabaseCount('approvals', 0);
    }

    public function test_active_admin_can_access_approval_page(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.account-approvals.index'))
            ->assertOk()
            ->assertViewIs('admin.account-approvals.index')
            ->assertSee('Persetujuan Registrasi');
    }

    public function test_superadmin_can_access_approval_page(): void
    {
        $admin = $this->createUser('superadmin');

        $this->actingAs($admin)
            ->get(route('admin.account-approvals.index'))
            ->assertOk();
    }

    public function test_regular_user_cannot_access_approval_page(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('admin.account-approvals.index'))
            ->assertForbidden();
    }

    public function test_regular_user_cannot_approve_account(): void
    {
        $actor = $this->createUser();

        $target = $this->createUser('user', 'pending');

        $this->actingAs($actor)
            ->patch(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            )
            ->assertForbidden();

        $this->assertSame('pending', $target->fresh()->status);

        $this->assertDatabaseCount('approvals', 0);
    }

    public function test_inactive_admin_cannot_approve_account(): void
    {
        $admin = $this->createUser('admin', 'inactive');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            )
            ->assertRedirect(route('account.status'));

        $this->assertSame('pending', $target->fresh()->status);
    }

    public function test_pending_account_is_listed(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->get(route('admin.account-approvals.index'))
            ->assertOk()
            ->assertSee($target->email)
            ->assertSee('Setujui akun')
            ->assertSee('Tolak akun');
    }

    public function test_administrators_are_not_listed(): void
    {
        $superadmin = $this->createUser('superadmin');

        $admin = $this->createUser('admin', 'pending');

        $this->actingAs($superadmin)
            ->get(route('admin.account-approvals.index'))
            ->assertOk()
            ->assertDontSee($admin->email);
    }

    public function test_approval_list_can_be_filtered(): void
    {
        $admin = $this->createUser('admin');

        $pending = $this->createUser('user', 'pending');

        $active = $this->createUser('user', 'active');

        $this->actingAs($admin)
            ->get(route('admin.account-approvals.index', [
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSee($active->email)
            ->assertDontSee($pending->email);
    }

    public function test_approval_list_can_be_searched(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $target->update([
            'name' => 'Unique Search Account',
        ]);

        $other = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->get(route('admin.account-approvals.index', [
                'search' => 'unique search',
            ]))
            ->assertOk()
            ->assertSee($target->email)
            ->assertDontSee($other->email);
    }

    public function test_admin_can_approve_pending_account(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                [
                    'decision' => 'approved',
                    'notes' => 'Data pengguna telah diverifikasi.',
                ]
            )
            ->assertRedirect(
                route('admin.account-approvals.index')
            )
            ->assertSessionHas('success');

        $target->refresh();

        $this->assertSame('active', $target->status);
        $this->assertEquals($admin->id, $target->approved_by);
        $this->assertNotNull($target->approved_at);
        $this->assertNull($target->rejection_reason);
        $this->assertTrue($target->isUser());
    }

    public function test_superadmin_can_reject_pending_account(): void
    {
        $admin = $this->createUser('superadmin');

        $target = $this->createUser('user', 'pending');

        $reason = 'Informasi pengguna tidak dapat diverifikasi.';

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                [
                    'decision' => 'rejected',
                    'notes' => $reason,
                ]
            )
            ->assertRedirect(
                route('admin.account-approvals.index')
            );

        $target->refresh();

        $this->assertSame('rejected', $target->status);
        $this->assertSame($reason, $target->rejection_reason);
        $this->assertNull($target->approved_by);
        $this->assertNull($target->approved_at);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->from(route('admin.account-approvals.index'))
            ->patch(
                route('admin.account-approvals.update', $target),
                ['decision' => 'rejected']
            )
            ->assertSessionHasErrors('notes');

        $this->assertSame('pending', $target->fresh()->status);

        $this->assertDatabaseCount('approvals', 0);
    }

    public function test_invalid_decision_is_rejected(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patchJson(
                route('admin.account-approvals.update', $target),
                ['decision' => 'invalid']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('decision');

        $this->assertDatabaseCount('approvals', 0);
    }

    public function test_approval_creates_decision_record(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                [
                    'decision' => 'approved',
                    'notes' => 'Data sesuai.',
                ]
            );

        $this->assertDatabaseHas('approvals', [
            'account_user_id' => $target->id,
            'actor_id' => $admin->id,
            'decision' => 'approved',
            'notes' => 'Data sesuai.',
        ]);
    }

    public function test_approval_sends_notification(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            );

        $notification = $target->notifications()
            ->firstOrFail();

        $this->assertSame(
            'account.approved',
            $notification->data['event']
        );

        $this->assertSame(
            'Registrasi Disetujui',
            $notification->data['title']
        );

        $this->assertEquals(
            $target->id,
            $notification->data['subject_id']
        );
    }

    public function test_rejection_sends_notification(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                [
                    'decision' => 'rejected',
                    'notes' => 'Data belum sesuai.',
                ]
            );

        $notification = $target->notifications()
            ->firstOrFail();

        $this->assertSame(
            'account.rejected',
            $notification->data['event']
        );

        $this->assertDatabaseHas('approvals', [
            'account_user_id' => $target->id,
            'actor_id' => $admin->id,
            'decision' => 'rejected',
            'notes' => 'Data belum sesuai.',
        ]);
    }

    public function test_approval_creates_activity_log(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            );

        $log = ActivityLog::query()
            ->where('action', 'account_approved')
            ->firstOrFail();

        $this->assertEquals($admin->id, $log->actor_id);
        $this->assertEquals($target->id, $log->subject_id);

        $this->assertSame(
            'pending',
            $log->old_values['status']
        );

        $this->assertSame(
            'active',
            $log->new_values['status']
        );

        $this->assertArrayNotHasKey(
            'password',
            $log->new_values
        );
    }

    public function test_account_cannot_be_approved_twice(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            )
            ->assertRedirect(
                route('admin.account-approvals.index')
            );

        $this->patchJson(
            route('admin.account-approvals.update', $target),
            ['decision' => 'approved']
        )->assertStatus(409);

        $this->assertSame(
            1,
            Approval::where('account_user_id', $target->id)
                ->count()
        );
    }

    public function test_rejected_account_cannot_be_approved_again(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'rejected');

        $this->actingAs($admin)
            ->patchJson(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            )
            ->assertStatus(409);

        $this->assertSame('rejected', $target->fresh()->status);
    }

    public function test_admin_cannot_approve_own_account(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->patchJson(
                route('admin.account-approvals.update', $admin),
                ['decision' => 'approved']
            )
            ->assertForbidden();
    }

    public function test_privileged_account_cannot_be_processed(): void
    {
        $admin = $this->createUser('superadmin');

        $target = $this->createUser('admin', 'pending');

        $this->actingAs($admin)
            ->patchJson(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            )
            ->assertForbidden();

        $this->assertSame('pending', $target->fresh()->status);
    }

    public function test_approval_rolls_back_when_notification_fails(): void
    {
        $admin = $this->createUser('admin');

        $target = $this->createUser('user', 'pending');

        Notification::shouldReceive('send')
            ->once()
            ->andThrow(
                new RuntimeException('Simulated notification failure')
            );

        $this->actingAs($admin)
            ->patchJson(
                route('admin.account-approvals.update', $target),
                ['decision' => 'approved']
            )
            ->assertStatus(500);

        $this->assertSame('pending', $target->fresh()->status);
        $this->assertNull($target->fresh()->approved_by);

        $this->assertDatabaseCount('approvals', 0);

        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'account_approved',
            'subject_id' => $target->id,
        ]);

        $this->assertSame(
            0,
            $target->notifications()->count()
        );
    }
}
