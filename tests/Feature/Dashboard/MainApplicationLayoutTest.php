<?php

namespace Tests\Feature\Dashboard;

use Tests\Feature\Database\DatabaseTestCase;

class MainApplicationLayoutTest extends DatabaseTestCase
{
    public function test_guest_cannot_access_dashboard_layout(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_superadmin_can_view_dashboard_layout(): void
    {
        $user = $this->createUser('superadmin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Selamat datang');
    }

    public function test_admin_can_view_dashboard_layout(): void
    {
        $user = $this->createUser('admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index');
    }

    public function test_regular_user_can_view_dashboard_layout(): void
    {
        $user = $this->createUser('user');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index');
    }

    public function test_pending_user_cannot_view_dashboard_layout(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_dashboard_displays_authenticated_user_information(): void
    {
        $user = $this->createUser('user');

        $user->update([
            'name' => 'Dashboard Test User',
            'department' => 'Information Technology',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('user', function ($viewUser) use ($user) {
                return $viewUser->is($user);
            })
            ->assertSee($user->name)
            ->assertSee($user->department)
            ->assertSee($user->role->display_name);
    }

    public function test_dashboard_contains_application_layout_structure(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="app-shell"', false)
            ->assertSee('id="app-sidebar"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('Langsung ke konten utama')
            ->assertSee(config('app.name'));
    }

    public function test_superadmin_can_see_account_approval_navigation(): void
    {
        $user = $this->createUser('superadmin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan Akun')
            ->assertSee(
                route('admin.account-approvals.index')
            );
    }

    public function test_admin_can_see_account_approval_navigation(): void
    {
        $user = $this->createUser('admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan Akun');
    }

    public function test_regular_user_cannot_see_administration_navigation(): void
    {
        $user = $this->createUser('user');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Persetujuan Akun')
            ->assertDontSee(
                route('admin.account-approvals.index')
            );
    }

    public function test_dashboard_contains_secure_logout_form(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'action="'.route('logout').'"',
                false
            )
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Keluar dari akun');
    }

    public function test_dashboard_displays_success_flash_message(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->withSession([
                'success' => 'Data berhasil disimpan.',
            ])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data berhasil disimpan.');
    }

    public function test_dashboard_displays_error_flash_message(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->withSession([
                'error' => 'Data gagal disimpan.',
            ])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data gagal disimpan.');
    }

    public function test_dashboard_navigation_marks_current_page(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('bg-brand-blue text-white');
    }

    public function test_dashboard_user_name_is_escaped(): void
    {
        $user = $this->createUser();

        $user->update([
            'name' => '<script>alert("test")</script>',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertDontSee($user->name, false);
    }

    public function test_dashboard_retains_no_store_cache_control(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }
}
