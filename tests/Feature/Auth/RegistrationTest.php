<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Database\DatabaseTestCase;

class RegistrationTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    private function registrationData(
        array $overrides = []
    ): array {
        return array_merge([
            'name' => 'Test Registered User',
            'email' => 'registered@example.test',
            'phone' => '081234567890',
            'department' => 'Information Technology',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }

    public function test_user_can_register(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $user = User::where(
            'email',
            'registered@example.test'
        )->firstOrFail();

        $this->assertAuthenticatedAs($user);

        $this->assertTrue($user->isUser());

        $this->assertSame('pending', $user->status);

        $this->assertNull($user->approved_at);

        $this->assertNull($user->approved_by);

        $this->assertNull($user->email_verified_at);
    }

    public function test_registered_password_is_hashed(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $user = User::firstOrFail();

        $this->assertNotSame(
            self::PASSWORD,
            $user->password
        );

        $this->assertTrue(
            Hash::check(
                self::PASSWORD,
                $user->password
            )
        );
    }

    public function test_pending_user_cannot_access_dashboard(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));

        $this->get(route('account.status'))
            ->assertOk()
            ->assertViewIs('auth.account-status')
            ->assertSee('Menunggu Persetujuan');
    }

    public function test_registration_normalizes_email(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData([
                'email' => ' REGISTERED@EXAMPLE.TEST ',
            ])
        )->assertRedirect(route('account.status'));

        $this->assertDatabaseHas('users', [
            'email' => 'registered@example.test',
        ]);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $user = $this->createUser();

        $this->from(route('register'))
            ->post(
                route('register.store'),
                $this->registrationData([
                    'email' => strtoupper($user->email),
                ])
            )
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);

        $this->assertGuest();
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->from(route('register'))
            ->post(
                route('register.store'),
                $this->registrationData([
                    'email' => 'invalid-email',
                ])
            )
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_short_password_is_rejected(): void
    {
        $this->from(route('register'))
            ->post(
                route('register.store'),
                $this->registrationData([
                    'password' => 'short',
                    'password_confirmation' => 'short',
                ])
            )
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->from(route('register'))
            ->post(
                route('register.store'),
                $this->registrationData([
                    'password_confirmation' => 'Different-Password-2026!',
                ])
            )
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_cannot_exceed_72_bytes(): void
    {
        $password = str_repeat('a', 73);

        $this->from(route('register'))
            ->post(
                route('register.store'),
                $this->registrationData([
                    'password' => $password,
                    'password_confirmation' => $password,
                ])
            )
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_optional_fields_can_be_empty(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData([
                'phone' => null,
                'department' => null,
            ])
        )->assertRedirect(route('account.status'));

        $user = User::firstOrFail();

        $this->assertNull($user->phone);

        $this->assertNull($user->department);
    }

    public function test_privilege_escalation_is_prevented(): void
    {
        $superadminRole = Role::where(
            'name',
            'superadmin'
        )->firstOrFail();

        $this->post(
            route('register.store'),
            $this->registrationData([
                'role_id' => $superadminRole->id,
                'status' => 'active',
                'approved_at' => now()->toDateTimeString(),
                'approved_by' => 999,
                'email_verified_at' => now()->toDateTimeString(),
            ])
        )->assertRedirect(route('account.status'));

        $user = User::firstOrFail();

        $this->assertTrue($user->isUser());

        $this->assertFalse($user->isSuperadmin());

        $this->assertSame('pending', $user->status);

        $this->assertNull($user->approved_at);

        $this->assertNull($user->approved_by);

        $this->assertNull($user->email_verified_at);
    }

    public function test_active_administrators_receive_notification(): void
    {
        $admin = $this->createUser('admin');

        $superadmin = $this->createUser('superadmin');

        $inactiveAdmin = $this->createUser(
            'admin',
            'inactive'
        );

        $pendingAdmin = $this->createUser(
            'admin',
            'pending'
        );

        $regularUser = $this->createUser();

        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $user = User::where(
            'email',
            'registered@example.test'
        )->firstOrFail();

        $this->assertSame(
            1,
            $admin->unreadNotifications()->count()
        );

        $this->assertSame(
            1,
            $superadmin->unreadNotifications()->count()
        );

        $this->assertSame(
            0,
            $inactiveAdmin->notifications()->count()
        );

        $this->assertSame(
            0,
            $pendingAdmin->notifications()->count()
        );

        $this->assertSame(
            0,
            $regularUser->notifications()->count()
        );

        $this->assertSame(
            0,
            $user->notifications()->count()
        );

        $notification = $admin
            ->unreadNotifications()
            ->firstOrFail();

        $this->assertSame(
            'account.registered',
            $notification->type
        );

        $this->assertSame(
            $user->id,
            $notification->data['subject_id']
        );

        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_registration_creates_activity_log(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $user = User::firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'module' => 'authentication',
            'action' => 'registered',
            'subject_id' => $user->id,
        ]);

        $log = $user->activityLogs()->firstOrFail();

        $this->assertSame([
            'role' => 'user',
            'status' => 'pending',
        ], $log->new_values);

        $this->assertArrayNotHasKey(
            'password',
            $log->new_values
        );
    }

    public function test_registration_does_not_create_approval(): void
    {
        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $this->assertDatabaseCount('approvals', 0);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('register'))
                ->post(route('register.store'), [])
                ->assertSessionHasErrors('email');
        }

        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertStatus(429);

        $this->assertGuest();

        $this->assertDatabaseCount('users', 0);

        $this->travel(61)->seconds();

        $this->post(
            route('register.store'),
            $this->registrationData()
        )->assertRedirect(route('account.status'));

        $this->assertAuthenticated();

        $this->travelBack();
    }
}
