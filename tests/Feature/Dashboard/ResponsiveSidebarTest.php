<?php

namespace Tests\Feature\Dashboard;

use Tests\Feature\Database\DatabaseTestCase;

class ResponsiveSidebarTest extends DatabaseTestCase
{
    public function test_dashboard_contains_sidebar_toggle(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('aria-label="Buka sidebar"', false);
    }

    public function test_sidebar_toggle_has_accessibility_attributes(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'aria-controls="app-sidebar"',
                false
            )
            ->assertSee(
                'aria-expanded="false"',
                false
            );
    }

    public function test_dashboard_contains_sidebar_close_button(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar-close"', false)
            ->assertSee('data-sidebar-close', false)
            ->assertSee(
                'aria-label="Tutup sidebar"',
                false
            );
    }

    public function test_dashboard_contains_sidebar_backdrop(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'id="sidebar-backdrop"',
                false
            )
            ->assertSee(
                'data-sidebar-backdrop',
                false
            );
    }

    public function test_dashboard_contains_focus_management_targets(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="app-sidebar"', false)
            ->assertSee('id="app-main"', false)
            ->assertSee('id="app-skip-link"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee(
                'aria-label="Sidebar aplikasi"',
                false
            );
    }

    public function test_superadmin_retains_management_navigation(): void
    {
        $user = $this->createUser('superadmin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('Persetujuan Akun')
            ->assertSee(
                route('admin.account-approvals.index')
            );
    }

    public function test_admin_retains_management_navigation(): void
    {
        $user = $this->createUser('admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('Persetujuan Akun');
    }

    public function test_regular_user_cannot_see_management_navigation(): void
    {
        $user = $this->createUser('user');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertDontSee('Persetujuan Akun');
    }

    public function test_pending_user_cannot_access_sidebar(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_sidebar_retains_secure_logout_form(): void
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
}
