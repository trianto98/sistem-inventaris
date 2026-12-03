<?php

namespace Tests\Feature\Profile;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Database\DatabaseTestCase;

class ProfileTest extends DatabaseTestCase
{
    protected function profileUser(
        string $role = 'user',
        string $status = 'active'
    ): User {
        $user = $this->createUser($role, $status);

        $user->update([
            'password' => 'OldPass123',
        ]);

        return $user;
    }

    protected function profilePayload(
        User $user,
        array $overrides = []
    ): array {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '081234567890',
            'department' => 'Information Technology',
            'current_password' => 'OldPass123',
        ], $overrides);
    }

    public function test_guest_cannot_access_profile(): void
    {
        $this->get(route('profile.show'))
            ->assertRedirect(route('login'));

        $this->patch(route('profile.update'))
            ->assertRedirect(route('login'));

        $this->patch(route('profile.password.update'))
            ->assertRedirect(route('login'));
    }

    public function test_nonactive_users_cannot_access_profile(): void
    {
        foreach ([
            'pending',
            'rejected',
            'inactive',
        ] as $status) {
            $user = $this->profileUser(
                'user',
                $status
            );

            $this->actingAs($user)
                ->get(route('profile.show'))
                ->assertRedirect(route('account.status'));

            $this->patch(
                route('profile.update'),
                $this->profilePayload($user)
            )->assertRedirect(route('account.status'));

            $this->patch(
                route('profile.password.update'),
                [
                    'current_password' => 'OldPass123',
                    'password' => 'NewPass123',
                    'password_confirmation' => 'NewPass123',
                ]
            )->assertRedirect(route('account.status'));
        }
    }

    public function test_all_active_roles_can_view_profile(): void
    {
        foreach ([
            'superadmin',
            'admin',
            'user',
        ] as $role) {
            $user = $this->profileUser($role);

            $this->actingAs($user)
                ->get(route('profile.show'))
                ->assertOk()
                ->assertViewIs('profile.show')
                ->assertSee('id="profile-page"', false)
                ->assertSee($user->email);
        }
    }

    public function test_profile_only_displays_authenticated_user(): void
    {
        $user = $this->profileUser();

        $otherUser = $this->profileUser();

        $this->actingAs($user)
            ->get(route('profile.show', [
                'user_id' => $otherUser->id,
            ]))
            ->assertOk()
            ->assertSee($user->email)
            ->assertDontSee($otherUser->email)
            ->assertDontSee(
                $user->getRawOriginal('password')
            );
    }

    public function test_user_can_update_personal_information(): void
    {
        $user = $this->profileUser();

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'name' => 'Updated Profile Name',
                    'email' => 'updated@example.test',
                ])
            )
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $account = $user->fresh();

        $this->assertSame(
            'Updated Profile Name',
            $account->name
        );

        $this->assertSame(
            'updated@example.test',
            $account->email
        );

        $this->assertSame(
            '081234567890',
            $account->phone
        );

        $this->assertSame(
            'Information Technology',
            $account->department
        );

        $this->assertTrue(
            Hash::check(
                'OldPass123',
                $account->password
            )
        );
    }

    public function test_profile_update_requires_current_password(): void
    {
        $user = $this->profileUser();

        $originalName = $user->name;

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'name' => 'Unauthorized update',
                    'current_password' => 'WrongPassword',
                ])
            )
            ->assertSessionHasErrors(
                ['current_password'],
                null,
                'profile'
            );

        $this->assertSame(
            $originalName,
            $user->fresh()->name
        );
    }

    public function test_profile_can_keep_own_email(): void
    {
        $user = $this->profileUser();

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user)
            )
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $user->email,
            $user->fresh()->email
        );
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $user = $this->profileUser();

        $otherUser = $this->profileUser();

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'email' => $otherUser->email,
                ])
            )
            ->assertSessionHasErrors(
                ['email'],
                null,
                'profile'
            );

        $this->assertSame(
            $user->email,
            $user->fresh()->email
        );
    }

    public function test_profile_email_is_normalized(): void
    {
        $user = $this->profileUser();

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'email' => '  NEWEMAIL@EXAMPLE.TEST  ',
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'newemail@example.test',
            $user->fresh()->email
        );
    }

    public function test_email_change_clears_email_verification(): void
    {
        $user = $this->profileUser();

        $user->email_verified_at = now();
        $user->save();

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'email' => 'changed@example.test',
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertNull(
            $user->fresh()->email_verified_at
        );
    }

    public function test_profile_update_cannot_change_privileges(): void
    {
        $user = $this->profileUser();

        $superadmin = $this->profileUser(
            'superadmin'
        );

        $originalRole = $user->role_id;

        $originalStatus = $user->status;

        $originalApprover = $user->approved_by;

        $originalPassword = $user->password;

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'name' => 'Safe name update',
                    'role_id' => $superadmin->role_id,
                    'status' => 'inactive',
                    'approved_by' => $superadmin->id,
                    'password' => 'InjectedPassword',
                ])
            )
            ->assertSessionHasNoErrors();

        $account = $user->fresh();

        $this->assertSame(
            'Safe name update',
            $account->name
        );

        $this->assertSame(
            $originalRole,
            $account->role_id
        );

        $this->assertSame(
            $originalStatus,
            $account->status
        );

        $this->assertSame(
            $originalApprover,
            $account->approved_by
        );

        $this->assertSame(
            $originalPassword,
            $account->password
        );
    }

    public function test_profile_update_cannot_modify_another_user(): void
    {
        $user = $this->profileUser();

        $otherUser = $this->profileUser();

        $originalName = $otherUser->name;

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'id' => $otherUser->id,
                    'user_id' => $otherUser->id,
                    'name' => 'My updated name',
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $originalName,
            $otherUser->fresh()->name
        );

        $this->assertSame(
            'My updated name',
            $user->fresh()->name
        );
    }

    public function test_profile_update_validates_required_fields(): void
    {
        $user = $this->profileUser();

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                [
                    'name' => '',
                    'email' => 'invalid-email',
                    'current_password' => '',
                ]
            )
            ->assertSessionHasErrors(
                ['name', 'email', 'current_password'],
                null,
                'profile'
            );
    }

    public function test_profile_update_creates_safe_activity_log(): void
    {
        $user = $this->profileUser();

        $originalName = $user->name;

        $this->actingAs($user)
            ->patch(
                route('profile.update'),
                $this->profilePayload($user, [
                    'name' => 'Logged profile update',
                ])
            )
            ->assertSessionHasNoErrors();

        $log = ActivityLog::query()
            ->where('actor_id', $user->id)
            ->where('action', 'profile_updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(
            $originalName,
            $log->old_values['name']
        );

        $this->assertSame(
            'Logged profile update',
            $log->new_values['name']
        );

        foreach ([
            'password',
            'current_password',
            'remember_token',
        ] as $field) {
            $this->assertArrayNotHasKey(
                $field,
                $log->old_values
            );

            $this->assertArrayNotHasKey(
                $field,
                $log->new_values
            );
        }
    }

    public function test_profile_page_is_not_cacheable(): void
    {
        $user = $this->profileUser();

        $response = $this->actingAs($user)
            ->get(route('profile.show'));

        $response->assertOk();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get(
                'Cache-Control',
                ''
            )
        );
    }
}
