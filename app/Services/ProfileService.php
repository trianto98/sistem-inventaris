<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public function updateProfile(
        User $user,
        array $data,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): User {
        return DB::transaction(function () use (
            $user,
            $data,
            $ipAddress,
            $userAgent
        ) {
            $account = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $this->ensureActiveAccount($account);

            $this->verifyCurrentPassword(
                $account,
                $data['current_password'],
                'profile'
            );

            $allowedFields = [
                'name',
                'email',
                'phone',
                'department',
            ];

            $oldValues = $account->only(
                $allowedFields
            );

            $account->fill(
                Arr::only($data, $allowedFields)
            );

            if ($account->isDirty('email')) {
                $account->email_verified_at = null;
            }

            if (! $account->isDirty()) {
                return $account;
            }

            $account->save();

            $newValues = $account->only(
                $allowedFields
            );

            ActivityLog::create([
                'actor_id' => $account->id,
                'module' => 'profile',
                'action' => 'profile_updated',
                'description' => 'Pengguna memperbarui profil pribadi.',
                'subject_type' => $account->getMorphClass(),
                'subject_id' => $account->id,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'occurred_at' => now(),
            ]);

            return $account;
        }, 3);
    }

    public function updatePassword(
        User $user,
        array $data,
        string $currentSessionId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): User {
        return DB::transaction(function () use (
            $user,
            $data,
            $currentSessionId,
            $ipAddress,
            $userAgent
        ) {
            $account = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $this->ensureActiveAccount($account);

            $this->verifyCurrentPassword(
                $account,
                $data['current_password'],
                'password'
            );

            if (
                Hash::check(
                    $data['password'],
                    $account->password
                )
            ) {
                throw ValidationException::withMessages([
                    'password' => 'Password baru harus berbeda dari password saat ini.',
                ])->errorBag('password');
            }

            // The User model uses the hashed password cast.
            $account->password = $data['password'];

            // Invalidate any previous remember-me token.
            $account->setRememberToken(
                Str::random(60)
            );

            $account->save();

            $revokedSessions = 0;

            if (config('session.driver') === 'database') {
                $revokedSessions = DB::connection(
                    config('session.connection')
                )
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $account->id)
                    ->where('id', '!=', $currentSessionId)
                    ->delete();
            }

            ActivityLog::create([
                'actor_id' => $account->id,
                'module' => 'profile',
                'action' => 'password_updated',
                'description' => 'Pengguna memperbarui password akun.',
                'subject_type' => $account->getMorphClass(),
                'subject_id' => $account->id,
                'new_values' => [
                    'password_changed' => true,
                    'revoked_sessions' => $revokedSessions,
                ],
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'occurred_at' => now(),
            ]);

            return $account;
        }, 3);
    }

    protected function ensureActiveAccount(
        User $user
    ): void {
        abort_unless($user->isActive(), 403);
    }

    protected function verifyCurrentPassword(
        User $user,
        string $password,
        string $errorBag
    ): void {
        if (
            strlen($password) > 72
            || ! Hash::check(
                $password,
                $user->password
            )
        ) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ])->errorBag($errorBag);
        }
    }
}
