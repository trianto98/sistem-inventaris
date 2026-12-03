<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Database\DatabaseTestCase;

class RoleMiddlewareTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware([
            'web',
            'auth',
            'active',
            'role:admin,superadmin',
        ])->get('/_test/management', function () {
            return response('Management Area');
        });

        Route::middleware([
            'web',
            'auth',
            'active',
            'role:superadmin',
        ])->get('/_test/superadmin', function () {
            return response('Superadmin Area');
        });

        Route::middleware([
            'web',
            'auth',
            'active',
            'role:user',
        ])->get('/_test/user', function () {
            return response('User Area');
        });

        Route::middleware([
            'web',
            'auth',
            'active',
            'role',
        ])->get('/_test/no-role-configured', function () {
            return response('Restricted Area');
        });
    }

    public function test_guest_cannot_access_role_protected_route(): void
    {
        $this->get('/_test/management')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_active_admin_can_access_management_area(): void
    {
        $admin = $this->createUser('admin', 'active');

        $this->actingAs($admin)
            ->get('/_test/management')
            ->assertOk()
            ->assertSee('Management Area');
    }

    public function test_active_superadmin_can_access_management_area(): void
    {
        $superadmin = $this->createUser(
            'superadmin',
            'active'
        );

        $this->actingAs($superadmin)
            ->get('/_test/management')
            ->assertOk()
            ->assertSee('Management Area');
    }

    public function test_user_cannot_access_management_area(): void
    {
        $user = $this->createUser('user', 'active');

        $this->actingAs($user)
            ->get('/_test/management')
            ->assertForbidden();
    }

    public function test_superadmin_can_access_superadmin_area(): void
    {
        $superadmin = $this->createUser(
            'superadmin',
            'active'
        );

        $this->actingAs($superadmin)
            ->get('/_test/superadmin')
            ->assertOk()
            ->assertSee('Superadmin Area');
    }

    public function test_admin_cannot_access_superadmin_area(): void
    {
        $admin = $this->createUser('admin', 'active');

        $this->actingAs($admin)
            ->get('/_test/superadmin')
            ->assertForbidden();
    }

    public function test_user_cannot_access_superadmin_area(): void
    {
        $user = $this->createUser('user', 'active');

        $this->actingAs($user)
            ->get('/_test/superadmin')
            ->assertForbidden();
    }

    public function test_user_can_access_user_area(): void
    {
        $user = $this->createUser('user', 'active');

        $this->actingAs($user)
            ->get('/_test/user')
            ->assertOk()
            ->assertSee('User Area');
    }

    public function test_admin_cannot_access_user_only_area(): void
    {
        $admin = $this->createUser('admin', 'active');

        $this->actingAs($admin)
            ->get('/_test/user')
            ->assertForbidden();
    }

    public function test_superadmin_cannot_access_user_only_area(): void
    {
        $superadmin = $this->createUser(
            'superadmin',
            'active'
        );

        $this->actingAs($superadmin)
            ->get('/_test/user')
            ->assertForbidden();
    }

    public function test_inactive_admin_cannot_access_management_area(): void
    {
        $admin = $this->createUser(
            'admin',
            'inactive'
        );

        $this->actingAs($admin)
            ->get('/_test/management')
            ->assertRedirect(route('account.status'));
    }

    public function test_pending_user_cannot_access_user_area(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get('/_test/user')
            ->assertRedirect(route('account.status'));
    }

    public function test_account_without_role_is_rejected(): void
    {
        $user = $this->createUser('user', 'active');

        $user->role_id = null;

        $user->save();

        $this->actingAs($user->fresh())
            ->get('/_test/management')
            ->assertForbidden();
    }

    public function test_wrong_role_json_request_returns_forbidden(): void
    {
        $user = $this->createUser('user', 'active');

        $this->actingAs($user)
            ->getJson('/_test/management')
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Kamu tidak memiliki izin untuk mengakses fitur ini.'
            );
    }

    public function test_route_without_allowed_roles_is_rejected(): void
    {
        $superadmin = $this->createUser(
            'superadmin',
            'active'
        );

        $this->actingAs($superadmin)
            ->get('/_test/no-role-configured')
            ->assertForbidden();
    }

    public function test_role_downgrade_removes_management_access(): void
    {
        $admin = $this->createUser('admin', 'active');

        $password = 'Testing-Password-2026!';

        $admin->update([
            'password' => $password,
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => $password,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/_test/management')
            ->assertOk();

        $userRole = Role::where(
            'name',
            'user'
        )->firstOrFail();

        User::whereKey($admin->id)->update([
            'role_id' => $userRole->id,
        ]);

        $this->app['auth']->guard('web')->forgetUser();

        $this->get('/_test/management')
            ->assertForbidden();

        $this->assertAuthenticatedAs($admin);

        $this->assertSame(
            'user',
            $this->app['auth']->user()->role->name
        );
    }
}
