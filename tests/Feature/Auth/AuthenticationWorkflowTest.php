<?php

namespace Tests\Feature\Auth;

use App\Models\Approval;
use App\Models\Stock;
use App\Models\User;
use Tests\Feature\Database\DatabaseTestCase;

class AuthenticationWorkflowTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    protected function registerUser(): User
    {
        $this->post(route('register.store'), [
            'name' => 'Workflow Test User',
            'email' => 'workflow@example.test',
            'phone' => '081234567890',
            'department' => 'Information Technology',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $user = User::where(
            'email',
            'workflow@example.test'
        )->firstOrFail();

        $this->assertAuthenticatedAs($user);

        $this->assertSame('pending', $user->status);

        $this->assertTrue($user->isUser());

        return $user;
    }

    public function test_registration_to_approval_workflow(): void
    {
        $admin = $this->createUser('superadmin');

        $initialStock = Stock::sum('quantity_available');

        $user = $this->registerUser();

        $this->assertDatabaseCount('approvals', 0);

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));

        $this->get(route('account.status'))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan');

        $this->assertSame(
            1,
            $admin->notifications()
                ->where('type', 'account.registered')
                ->count()
        );

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $user),
                [
                    'decision' => 'approved',
                    'notes' => 'Data telah diverifikasi.',
                ]
            )
            ->assertRedirect(
                route('admin.account-approvals.index')
            );

        $user->refresh();

        $this->assertSame('active', $user->status);

        $this->assertEquals(
            $admin->id,
            $user->approved_by
        );

        $this->assertTrue($user->isUser());

        $this->assertDatabaseHas('approvals', [
            'account_user_id' => $user->id,
            'actor_id' => $admin->id,
            'decision' => 'approved',
        ]);

        $this->assertSame(
            1,
            $user->notifications()
                ->where('type', 'account.approved')
                ->count()
        );

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'account_approved',
            'actor_id' => $admin->id,
            'subject_id' => $user->id,
        ]);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertOk();

        $this->get(route('admin.account-approvals.index'))
            ->assertForbidden();

        $this->assertEquals(
            $initialStock,
            Stock::sum('quantity_available')
        );
    }

    public function test_registration_to_rejection_workflow(): void
    {
        $admin = $this->createUser('admin');

        $initialStock = Stock::sum('quantity_available');

        $user = $this->registerUser();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $reason = 'Data departemen belum dapat diverifikasi.';

        $this->actingAs($admin)
            ->patch(
                route('admin.account-approvals.update', $user),
                [
                    'decision' => 'rejected',
                    'notes' => $reason,
                ]
            )
            ->assertRedirect(
                route('admin.account-approvals.index')
            );

        $user->refresh();

        $this->assertSame('rejected', $user->status);

        $this->assertSame(
            $reason,
            $user->rejection_reason
        );

        $this->assertNull($user->approved_at);

        $this->assertDatabaseHas('approvals', [
            'account_user_id' => $user->id,
            'actor_id' => $admin->id,
            'decision' => 'rejected',
        ]);

        $this->assertSame(
            1,
            $user->notifications()
                ->where('type', 'account.rejected')
                ->count()
        );

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'account_rejected',
            'subject_id' => $user->id,
        ]);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $this->get(route('account.status'))
            ->assertOk()
            ->assertSee('Registrasi Ditolak')
            ->assertSee($reason);

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));

        $this->assertEquals(
            $initialStock,
            Stock::sum('quantity_available')
        );
    }

    public function test_registration_cannot_assign_administrator_privileges(): void
    {
        $admin = $this->createUser('superadmin');

        $this->post(route('register.store'), [
            'name' => 'Privilege Test User',
            'email' => 'privilege-workflow@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role_id' => $admin->role_id,
            'status' => 'active',
            'approved_by' => $admin->id,
            'approved_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('account.status'));

        $user = User::where(
            'email',
            'privilege-workflow@example.test'
        )->firstOrFail();

        $this->assertTrue($user->isUser());

        $this->assertSame('pending', $user->status);

        $this->assertNull($user->approved_by);

        $this->assertNull($user->approved_at);

        $this->assertSame(
            0,
            Approval::where(
                'account_user_id',
                $user->id
            )->count()
        );

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }
}
