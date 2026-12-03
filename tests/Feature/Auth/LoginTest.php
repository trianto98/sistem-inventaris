<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\Feature\Database\DatabaseTestCase;

class LoginTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    private function createLoginUser(
        string $role = 'user',
        string $status = 'active'
    ): User {
        $user = $this->createUser($role, $status);

        $user->update([
            'password' => self::PASSWORD,
        ]);

        return $user;
    }

    public function test_active_user_can_login(): void
    {
        $user = $this->createLoginUser();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_login(): void
    {
        $user = $this->createLoginUser('admin');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_superadmin_can_login(): void
    {
        $user = $this->createLoginUser('superadmin');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->createLoginUser();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'WrongPassword',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau password tidak sesuai.',
            ]);

        $this->assertGuest();
    }

    public function test_unknown_email_is_rejected(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'unknown@example.test',
                'password' => self::PASSWORD,
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau password tidak sesuai.',
            ]);

        $this->assertGuest();
    }

    public function test_pending_user_redirects_to_account_status(): void
    {
        $user = $this->createLoginUser(
            'user',
            'pending'
        );

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_rejected_user_redirects_to_account_status(): void
    {
        $user = $this->createLoginUser(
            'user',
            'rejected'
        );

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_inactive_user_redirects_to_account_status(): void
    {
        $user = $this->createLoginUser(
            'user',
            'inactive'
        );

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_login_normalizes_email(): void
    {
        $user = $this->createLoginUser();

        $this->post(route('login.store'), [
            'email' => ' '.strtoupper($user->email).' ',
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_is_logged(): void
    {
        $user = $this->createLoginUser();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'module' => 'authentication',
            'action' => 'login_success',
            'subject_id' => $user->id,
        ]);
    }

    public function test_failed_login_is_logged(): void
    {
        $user = $this->createLoginUser();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'WrongPassword',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => null,
            'module' => 'authentication',
            'action' => 'login_failed',
        ]);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->freezeTime();

        try {
            $user = $this->createLoginUser();

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->from(route('login'))
                    ->post(route('login.store'), [
                        'email' => $user->email,
                        'password' => 'WrongPassword',
                    ])
                    ->assertSessionHasErrors([
                        'email' => 'Email atau password tidak sesuai.',
                    ]);
            }

            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => $user->email,
                    'password' => self::PASSWORD,
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');

            $message = session('errors')->first('email');

            $this->assertStringContainsString(
                'Terlalu banyak percobaan login.',
                $message
            );

            $this->assertGuest();

            $this->assertDatabaseCount('activity_logs', 5);

            $this->travel(65)->seconds();

            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => self::PASSWORD,
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($user);

        } finally {
            $this->travelBack();
        }
    }
}
