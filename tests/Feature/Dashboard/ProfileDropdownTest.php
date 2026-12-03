<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Support\Facades\Route;
use Tests\Feature\Database\DatabaseTestCase;

class ProfileDropdownTest extends DatabaseTestCase
{
    public function test_dashboard_contains_profile_dropdown(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="app-navbar"', false)
            ->assertSee('id="profile-dropdown"', false)
            ->assertSee('data-profile-dropdown', false)
            ->assertSee('id="profile-toggle"', false)
            ->assertSee('id="profile-panel"', false);
    }

    public function test_profile_toggle_has_accessible_name(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Menu akun"', false)
            ->assertSee('aria-controls="profile-panel"', false);
    }

    public function test_profile_dropdown_displays_authenticated_user(): void
    {
        $user = $this->createUser();

        $user->update([
            'name' => 'Profile Test User',
            'email' => 'profile-test@example.test',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email);
    }

    public function test_profile_dropdown_does_not_display_other_user_email(): void
    {
        $user = $this->createUser();

        $otherUser = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertDontSee($otherUser->email);
    }

    public function test_superadmin_profile_displays_correct_role(): void
    {
        $user = $this->createUser('superadmin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->role->display_name);
    }

    public function test_admin_profile_displays_correct_role(): void
    {
        $user = $this->createUser('admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->role->display_name);
    }

    public function test_regular_user_profile_displays_correct_role(): void
    {
        $user = $this->createUser('user');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->role->display_name)
            ->assertDontSee('Persetujuan Akun');
    }

    public function test_profile_navigation_is_safe_when_route_is_unavailable(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Profil saya');

        if (Route::has('profile.show')) {
            $response->assertSee(route('profile.show'));
        } else {
            $response->assertSee('aria-disabled="true"', false)
                ->assertSee('Segera');
        }
    }

    public function test_profile_contains_secure_logout_form(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();

        $document = new \DOMDocument;

        $document->loadHTML(
            $response->getContent(),
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );

        $form = $document->getElementById(
            'profile-logout-form'
        );

        $this->assertNotNull($form);

        $this->assertSame(
            route('logout'),
            $form->getAttribute('action')
        );

        $this->assertSame(
            'POST',
            strtoupper($form->getAttribute('method'))
        );

        $xpath = new \DOMXPath($document);

        $tokens = $xpath->query(
            './/input[@name="_token"]',
            $form
        );

        $this->assertSame(1, $tokens->length);

        $this->assertNotEmpty(
            $tokens->item(0)->getAttribute('value')
        );
    }

    public function test_authenticated_user_can_logout_from_profile(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'action' => 'logout',
        ]);
    }

    public function test_profile_does_not_expose_password_hash(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee($user->getRawOriginal('password'));
    }

    public function test_profile_user_name_is_escaped(): void
    {
        $user = $this->createUser();

        $user->update([
            'name' => '<script>alert("profile")</script>',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertDontSee($user->name, false);
    }

    public function test_pending_user_cannot_access_profile_dropdown(): void
    {
        $user = $this->createUser('user', 'pending');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('account.status'));
    }

    public function test_profile_dropdown_retains_sidebar_toggle(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('aria-controls="app-sidebar"', false)
            ->assertSee('id="profile-dropdown"', false);
    }
}
