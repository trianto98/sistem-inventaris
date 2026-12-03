<?php

namespace Tests\Feature\Auth;

use Tests\Feature\Database\DatabaseTestCase;

class ActiveAccountMiddlewareTest extends DatabaseTestCase
{
    public function test_guest_cannot_access_active_route(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_active_user_can_access_dashboard(): void
    {
        $user = $this->createUser('user', 'active');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Selamat datang');
    }

    public function test_active_admin_can_access_dashboard(): void
    {
        $admin = $this->createUser('admin', 'active');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_active_superadmin_can_access_dashboard(): void
    {
        $superadmin = $this->createUser(
            'superadmin',
            'active'
        );

        $this->actingAs($superadmin)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_pending_account_cannot_access_dashboard(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_rejected_account_cannot_access_dashboard(): void
    {
        $user = $this->createUser('user', 'rejected');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_inactive_account_cannot_access_dashboard(): void
    {
        $user = $this->createUser('user', 'inactive');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_pending_account_can_access_account_status(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertViewIs('auth.account-status')
            ->assertSee('Menunggu Persetujuan');
    }

    public function test_inactive_account_can_logout(): void
    {
        $user = $this->createUser('user', 'inactive');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_access_dashboard(): void
    {
        $admin = $this->createUser('admin', 'inactive');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_deactivated_account_loses_dashboard_access(): void
    {
        $user = $this->createUser('user', 'active');

        $password = 'Testing-Password-2026!';

        $user->update([
            'password' => $password,
        ]);

        // Login melalui LoginController.
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        // Memastikan dashboard dapat diakses.
        $this->get(route('dashboard'))
            ->assertOk();

        // Simulasi administrator menonaktifkan akun.
        $user->status = 'inactive';

        $user->save();

        // Hapus instance pengguna dari guard,
        // tetapi pertahankan session login.
        $this->app['auth']->guard('web')->forgetUser();

        // Memastikan status terbaru dibaca dari database.
        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));

        $this->assertAuthenticatedAs($user);

        $this->assertSame(
            'inactive',
            $this->app['auth']->user()->status
        );
    }

    public function test_approved_account_can_access_dashboard(): void
    {
        $user = $this->createUser('user', 'pending');

        $password = 'Testing-Password-2026!';

        $user->update([
            'password' => $password,
        ]);

        // Login melalui LoginController.
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('account.status'));

        $this->assertAuthenticatedAs($user);

        // Akun pending belum dapat mengakses dashboard.
        $this->get(route('dashboard'))
            ->assertRedirect(route('account.status'));

        // Simulasi administrator menyetujui akun.
        $user->status = 'active';

        $user->approved_at = now();

        $user->save();

        // Hapus instance pengguna dari guard,
        // tetapi pertahankan session login.
        $this->app['auth']->guard('web')->forgetUser();

        // Akun yang sudah aktif dapat mengakses dashboard.
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Selamat datang');

        $this->assertAuthenticatedAs($user);

        $this->assertSame(
            'active',
            $this->app['auth']->user()->status
        );
    }

    public function test_guest_json_request_returns_unauthorized(): void
    {
        $this->getJson(route('dashboard'))
            ->assertUnauthorized();
    }

    public function test_inactive_json_request_returns_forbidden(): void
    {
        $user = $this->createUser('user', 'inactive');

        $this->actingAs($user)
            ->getJson(route('dashboard'))
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Akun kamu belum aktif.'
            );
    }
}
