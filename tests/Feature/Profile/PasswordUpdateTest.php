<?php

namespace Tests\Feature\Profile;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Feature\Database\DatabaseTestCase;

class PasswordUpdateTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'password-policy.min_length' => 8,
            'password-policy.max_bytes' => 72,
        ]);
    }

    protected function passwordUser(): User
    {
        $user = $this->createUser();

        $user->update([
            'password' => 'OldPass123',
        ]);

        return $user;
    }

    protected function passwordPayload(
        array $overrides = []
    ): array {
        return array_merge([
            'current_password' => 'OldPass123',
            'password' => 'NewPass8',
            'password_confirmation' => 'NewPass8',
        ], $overrides);
    }

    public function test_user_can_update_password_with_eight_characters(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload()
            )
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $account = $user->fresh();

        $this->assertTrue(
            Hash::check(
                'NewPass8',
                $account->password
            )
        );

        $this->assertFalse(
            Hash::check(
                'OldPass123',
                $account->password
            )
        );

        $this->assertNotSame(
            'NewPass8',
            $account->getRawOriginal('password')
        );
    }

    public function test_password_shorter_than_eight_characters_is_rejected(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'password' => 'Seven77',
                    'password_confirmation' => 'Seven77',
                ])
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );

        $this->assertTrue(
            Hash::check(
                'OldPass123',
                $user->fresh()->password
            )
        );
    }

    public function test_password_minimum_is_configurable(): void
    {
        config([
            'password-policy.min_length' => 12,
        ]);

        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload()
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'current_password' => 'WrongPassword',
                ])
            )
            ->assertSessionHasErrors(
                ['current_password'],
                null,
                'password'
            );

        $this->assertTrue(
            Hash::check(
                'OldPass123',
                $user->fresh()->password
            )
        );
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'password_confirmation' =>
                        'DifferentPassword',
                ])
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );
    }

    public function test_new_password_must_differ_from_current_password(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'password' => 'OldPass123',
                    'password_confirmation' => 'OldPass123',
                ])
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );
    }

    public function test_password_cannot_exceed_seventy_two_bytes(): void
    {
        $user = $this->passwordUser();

        $password = str_repeat('a', 73);

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'password' => $password,
                    'password_confirmation' => $password,
                ])
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );
    }

    public function test_password_byte_limit_applies_to_unicode(): void
    {
        $user = $this->passwordUser();

        $password = str_repeat('é', 37);

        $this->assertSame(74, strlen($password));

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'password' => $password,
                    'password_confirmation' => $password,
                ])
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );
    }

    public function test_password_update_keeps_current_user_authenticated(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload()
            )
            ->assertRedirect(route('profile.show'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('profile.show'))
            ->assertOk();
    }

    public function test_password_update_regenerates_session_and_csrf_token(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user);

        $this->withSession([
            '_token' => Str::random(40),
        ]);

        $session = $this->app['session.store'];

        $oldSessionId = $session->getId();

        $oldToken = $session->token();

        $this->patch(
            route('profile.password.update'),
            $this->passwordPayload()
        )->assertRedirect(route('profile.show'));

        $this->assertNotSame(
            $oldSessionId,
            $session->getId()
        );

        $this->assertNotSame(
            $oldToken,
            $session->token()
        );
    }

    public function test_password_update_creates_safe_activity_log(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload()
            )
            ->assertSessionHasNoErrors();

        $log = ActivityLog::query()
            ->where('actor_id', $user->id)
            ->where('action', 'password_updated')
            ->firstOrFail();

        $this->assertTrue(
            $log->new_values['password_changed']
        );

        $serialized = json_encode(
            $log->getAttributes()
        );

        $this->assertStringNotContainsString(
            'OldPass123',
            $serialized
        );

        $this->assertStringNotContainsString(
            'NewPass8',
            $serialized
        );

        $this->assertStringNotContainsString(
            $user->fresh()->password,
            $serialized
        );

        $this->assertArrayNotHasKey(
            'password',
            $log->new_values
        );
    }

    public function test_password_update_does_not_change_role_or_profile(): void
    {
        $user = $this->passwordUser();

        $original = $user->only([
            'name',
            'email',
            'role_id',
            'status',
            'approved_by',
        ]);

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'name' => 'Injected name',
                    'email' => 'injected@example.test',
                    'role_id' => 1,
                    'status' => 'inactive',
                    'approved_by' => 1,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $original,
            $user->fresh()->only(array_keys($original))
        );
    }

    public function test_failed_password_validation_does_not_flash_passwords(): void
    {
        $user = $this->passwordUser();

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload([
                    'password' => 'short',
                    'password_confirmation' => 'short',
                ])
            )
            ->assertSessionHasErrors(
                ['password'],
                null,
                'password'
            );

        $oldInput = session()->get(
            '_old_input',
            []
        );

        foreach ([
            'current_password',
            'password',
            'password_confirmation',
        ] as $field) {
            $this->assertArrayNotHasKey(
                $field,
                $oldInput
            );
        }
    }

    public function test_password_service_revokes_other_database_sessions(): void
    {
        $user = $this->passwordUser();

        $otherUser = $this->passwordUser();

        config([
            'session.driver' => 'database',
            'session.connection' => null,
            'session.table' => 'sessions',
        ]);

        $currentSessionId = Str::random(40);

        $otherSessionId = Str::random(40);

        $unrelatedSessionId = Str::random(40);

        foreach ([
            [$currentSessionId, $user->id],
            [$otherSessionId, $user->id],
            [$unrelatedSessionId, $otherUser->id],
        ] as [$sessionId, $userId]) {
            DB::table('sessions')->insert([
                'id' => $sessionId,
                'user_id' => $userId,
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }

        app(\App\Services\ProfileService::class)
            ->updatePassword(
                user: $user,
                data: $this->passwordPayload(),
                currentSessionId: $currentSessionId,
            );

        $this->assertDatabaseHas('sessions', [
            'id' => $currentSessionId,
        ]);

        $this->assertDatabaseMissing('sessions', [
            'id' => $otherSessionId,
        ]);

        $this->assertDatabaseHas('sessions', [
            'id' => $unrelatedSessionId,
        ]);

        $this->assertTrue(
            Hash::check(
                'NewPass8',
                $user->fresh()->password
            )
        );
    }

    public function test_password_change_invalidates_remember_token(): void
    {
        $user = $this->passwordUser();

        $user->setRememberToken(
            Str::random(60)
        );

        $user->save();

        $originalToken = $user->getRememberToken();

        $this->actingAs($user)
            ->patch(
                route('profile.password.update'),
                $this->passwordPayload()
            )
            ->assertSessionHasNoErrors();

        $this->assertNotSame(
            $originalToken,
            $user->fresh()->getRememberToken()
        );
    }
}
