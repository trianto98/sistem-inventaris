<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\DatabaseTestCase;

class DatabaseSessionTest extends DatabaseTestCase
{
    private const PASSWORD = 'Testing-Password-2026!';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'session.driver' => 'database',
            'session.connection' => config('database.default'),
            'session.table' => 'sessions',
            'session.lifetime' => 30,
            'session.encrypt' => true,
            'session.serialization' => 'json',
            'session.lottery' => [0, 100],
        ]);

        $this->assertSame(
            'inventaris_test',
            DB::connection()->getDatabaseName()
        );
    }

    protected function loginUser(User $user): string
    {
        $user->update([
            'password' => self::PASSWORD,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        return session()->getId();
    }

    protected function useFreshSession(
        string $sessionId
    ): void {
        // Reset authentication guard.
        $this->app['auth']->forgetGuards();

        $this->app->forgetInstance('auth.driver');

        // Reset session manager dan session store.
        $this->app['session']->forgetDrivers();

        $this->app->forgetInstance('session.store');

        // Gunakan kembali cookie session yang akan diuji.
        $this->withCookie(
            config('session.cookie'),
            $sessionId
        );
    }

    public function test_authenticated_session_is_stored_in_database(): void
    {
        $user = $this->createUser();

        $sessionId = $this->loginUser($user);

        $this->assertDatabaseHas('sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
        ]);
    }

    public function test_database_session_payload_is_encrypted_json(): void
    {
        $user = $this->createUser();

        $sessionId = $this->loginUser($user);

        $record = DB::table('sessions')
            ->where('id', $sessionId)
            ->first();

        $this->assertNotNull($record);

        $encryptedPayload = base64_decode(
            $record->payload,
            true
        );

        $this->assertNotFalse($encryptedPayload);

        $decryptedPayload = Crypt::decrypt(
            $encryptedPayload
        );

        $this->assertIsString($decryptedPayload);

        $data = json_decode(
            $decryptedPayload,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertIsArray($data);

        $this->assertArrayHasKey('_token', $data);

        $this->assertStringNotContainsString(
            self::PASSWORD,
            $decryptedPayload
        );
    }

    public function test_login_destroys_previous_guest_session(): void
    {
        $user = $this->createUser();

        $this->get(route('login'))
            ->assertOk();

        $guestSessionId = session()->getId();

        $this->assertDatabaseHas('sessions', [
            'id' => $guestSessionId,
        ]);

        $this->useFreshSession($guestSessionId);

        $authenticatedSessionId = $this->loginUser($user);

        $this->assertNotSame(
            $guestSessionId,
            $authenticatedSessionId
        );

        $this->assertDatabaseMissing('sessions', [
            'id' => $guestSessionId,
        ]);

        $this->assertDatabaseHas('sessions', [
            'id' => $authenticatedSessionId,
            'user_id' => $user->id,
        ]);
    }

    public function test_logout_destroys_authenticated_database_session(): void
    {
        $user = $this->createUser();

        $sessionId = $this->loginUser($user);

        $this->useFreshSession($sessionId);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertDatabaseMissing('sessions', [
            'id' => $sessionId,
        ]);
    }

    public function test_destroyed_session_cannot_be_reused(): void
    {
        $user = $this->createUser();

        $sessionId = $this->loginUser($user);

        $this->useFreshSession($sessionId);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', [
            'id' => $sessionId,
        ]);

        $this->useFreshSession($sessionId);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_expired_database_session_cannot_authenticate(): void
    {
        $user = $this->createUser();

        $sessionId = $this->loginUser($user);

        DB::table('sessions')
            ->where('id', $sessionId)
            ->update([
                'last_activity' => now()
                    ->subMinutes(31)
                    ->timestamp,
            ]);

        $this->useFreshSession($sessionId);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_valid_database_session_can_authenticate(): void
    {
        $user = $this->createUser();

        $sessionId = $this->loginUser($user);

        $this->useFreshSession($sessionId);

        $this->get(route('dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);
    }
}
