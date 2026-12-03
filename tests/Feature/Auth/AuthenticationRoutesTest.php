<?php

namespace Tests\Feature\Auth;

use Tests\Feature\Database\DatabaseTestCase;

class AuthenticationRoutesTest extends DatabaseTestCase
{
    public function test_home_redirects_guest_to_login(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_guest_can_access_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Selamat datang');
    }

    public function test_guest_can_access_register_page(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('Buat akun baru');
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_account_status(): void
    {
        $this->get(route('account.status'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_cannot_access_login(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_user_cannot_access_register(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_active_user_can_access_dashboard(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Selamat datang');
    }

    public function test_pending_user_is_redirected_to_account_status(): void
    {
        $user = $this->createUser(
            'user',
            'pending'
        );

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_inactive_user_can_access_account_status(): void
    {
        $user = $this->createUser('user', 'inactive');

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertViewIs('auth.account-status')
            ->assertSee('Akun Dinonaktifkan');
    }

    public function test_active_user_is_redirected_from_account_status(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_does_not_accept_get_request(): void
    {
        $this->get('/logout')
            ->assertStatus(405);
    }

    public function test_login_requires_credentials(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email',
                'password',
            ]);

        $this->assertGuest();
    }

    public function test_registration_requires_valid_input(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'name',
                'email',
                'password',
            ]);

        $this->assertDatabaseCount('users', 0);

        $this->assertGuest();
    }
}
