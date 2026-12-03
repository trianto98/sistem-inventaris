<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Database\DatabaseTestCase;

class CreateSuperadminTest extends DatabaseTestCase
{
    public function test_superadmin_can_be_created(): void
    {
        $password = 'TestPassword-Only-2026!';

        $this->artisan('app:create-superadmin')
            ->expectsQuestion(
                'Nama lengkap',
                'Test Superadmin'
            )
            ->expectsQuestion(
                'Alamat email',
                'superadmin@example.test'
            )
            ->expectsQuestion(
                'Password',
                $password
            )
            ->expectsQuestion(
                'Konfirmasi password',
                $password
            )
            ->expectsConfirmation(
                'Buat akun Superadmin ini?',
                'yes'
            )
            ->assertExitCode(0);

        $user = User::where(
            'email',
            'superadmin@example.test'
        )->firstOrFail();

        $this->assertTrue($user->isSuperadmin());

        $this->assertTrue($user->isActive());

        $this->assertNotNull($user->approved_at);

        $this->assertNotSame(
            $password,
            $user->password
        );

        $this->assertTrue(
            Hash::check($password, $user->password)
        );

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'authentication',
            'action' => 'superadmin_created',
            'subject_id' => $user->id,
        ]);

        $this->assertSame(
            1,
            ActivityLog::where(
                'action',
                'superadmin_created'
            )->count()
        );
    }

    public function test_duplicate_superadmin_is_rejected(): void
    {
        $this->createUser('superadmin');

        $this->artisan('app:create-superadmin')
            ->expectsOutput(
                'Akun Superadmin sudah tersedia.'
            )
            ->assertExitCode(1);

        $this->assertSame(
            1,
            User::whereHas(
                'role',
                fn ($query) => $query->where('name', 'superadmin')
            )->count()
        );
    }

    public function test_invalid_password_is_rejected(): void
    {
        $this->artisan('app:create-superadmin')
            ->expectsQuestion(
                'Nama lengkap',
                'Test Superadmin'
            )
            ->expectsQuestion(
                'Alamat email',
                'superadmin@example.test'
            )
            ->expectsQuestion(
                'Password',
                'short'
            )
            ->expectsQuestion(
                'Konfirmasi password',
                'short'
            )
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_creation_can_be_cancelled(): void
    {
        $password = 'TestPassword-Only-2026!';

        $this->artisan('app:create-superadmin')
            ->expectsQuestion(
                'Nama lengkap',
                'Test Superadmin'
            )
            ->expectsQuestion(
                'Alamat email',
                'superadmin@example.test'
            )
            ->expectsQuestion(
                'Password',
                $password
            )
            ->expectsQuestion(
                'Konfirmasi password',
                $password
            )
            ->expectsConfirmation(
                'Buat akun Superadmin ini?',
                'no'
            )
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }
}
