<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Database\DatabaseTestCase;

class SessionSecurityTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    public function test_login_regenerates_session_id(): void
    {
        $user = $this->createUser();

        $user->update([
            'password' => self::PASSWORD,
        ]);

        $this->withSession([
            'security_test' => true,
        ]);

        $oldSessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->assertNotSame(
            $oldSessionId,
            session()->getId()
        );
    }

    public function test_registration_regenerates_session_id(): void
    {
        $this->withSession([
            'security_test' => true,
        ]);

        $oldSessionId = session()->getId();

        $this->post(route('register.store'), [
            'name' => 'Session Security Test User',
            'email' => 'session-security@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect(route('account.status'));

        $this->assertAuthenticated();

        $this->assertNotSame(
            $oldSessionId,
            session()->getId()
        );
    }

    public function test_logout_regenerates_session_id(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->withSession([
                'security_test' => true,
            ]);

        $oldSessionId = session()->getId();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertNotSame(
            $oldSessionId,
            session()->getId()
        );
    }

    public function test_logout_removes_previous_session_data(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->withSession([
                'private_test_data' => 'Sensitive value',
            ])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('private_test_data');

        $this->assertGuest();

        $this->assertFalse(
            session()->has(Auth::guard('web')->getName())
        );
    }

    public function test_logout_regenerates_csrf_token(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->withSession([
                '_token' => 'previous-test-token',
            ]);

        $oldToken = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertNotEmpty(session()->token());

        $this->assertNotSame(
            $oldToken,
            session()->token()
        );
    }

    public function test_logout_creates_activity_log(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'module' => 'authentication',
            'action' => 'logout',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
        ]);
    }

    public function test_pending_user_logout_is_logged(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'action' => 'logout',
        ]);
    }

    public function test_guest_logout_does_not_create_activity_log(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertSame(
            0,
            ActivityLog::where('action', 'logout')->count()
        );
    }

    public function test_logout_returns_success_message(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas(
                'success',
                'Kamu telah berhasil keluar dari sistem.'
            );
    }

    public function test_dashboard_cannot_be_accessed_after_logout(): void
    {
        $user = $this->createUser();

        $user->update([
            'password' => self::PASSWORD,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->app['auth']->guard('web')->forgetUser();

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_login_page_is_not_cacheable(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );

        $response->assertHeader(
            'Pragma',
            'no-cache'
        );
    }

    public function test_registration_page_is_not_cacheable(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }

    public function test_dashboard_is_not_cacheable(): void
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

    public function test_account_status_page_is_not_cacheable(): void
    {
        $user = $this->createUser('user', 'pending');

        $response = $this->actingAs($user)
            ->get(route('account.status'));

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }

    public function test_admin_approval_page_is_not_cacheable(): void
    {
        $admin = $this->createUser('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.account-approvals.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }

    public function test_logout_response_is_not_cacheable(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->post(route('logout'));

        $response->assertRedirect(route('login'));

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }
}
