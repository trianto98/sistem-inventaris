<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateSuperadmin extends Command
{
    protected $signature = 'app:create-superadmin';

    protected $description =
        'Membuat akun Superadmin pertama secara aman';

    public function handle(): int
    {
        $this->info('===== CREATE SUPERADMIN =====');

        $role = Role::where('name', 'superadmin')->first();

        if (! $role) {
            $this->error(
                'Role superadmin tidak ditemukan. Jalankan RoleSeeder.'
            );

            return self::FAILURE;
        }

        if (User::where('role_id', $role->id)->exists()) {
            $this->error(
                'Akun Superadmin sudah tersedia.'
            );

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama lengkap'));

        $email = Str::lower(
            trim((string) $this->ask('Alamat email'))
        );

        $password = $this->secret('Password', false);

        $passwordConfirmation = $this->secret(
            'Konfirmasi password',
            false
        );

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (strlen($password) > 72) {
            $this->error(
                'Password tidak boleh melebihi 72 byte.'
            );

            return self::FAILURE;
        }

        $this->newLine();

        $this->table(
            ['Informasi', 'Nilai'],
            [
                ['Nama', $name],
                ['Email', $email],
                ['Role', 'Superadmin'],
                ['Status', 'Active'],
            ]
        );

        if (! $this->confirm(
            'Buat akun Superadmin ini?'
        )) {
            $this->warn('Pembuatan akun dibatalkan.');

            return self::SUCCESS;
        }

        $user = DB::transaction(
            function () use (
                $role,
                $name,
                $email,
                $password
            ) {
                $lockedRole = Role::whereKey($role->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (User::where(
                    'role_id',
                    $lockedRole->id
                )->exists()) {
                    return null;
                }

                $user = new User([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                ]);

                $user->role_id = $lockedRole->id;
                $user->status = 'active';
                $user->approved_at = now();

                $user->save();

                $log = ActivityLog::make([
                    'module' => 'authentication',
                    'action' => 'superadmin_created',
                    'description' => 'Akun Superadmin pertama dibuat melalui Artisan.',
                    'new_values' => [
                        'role' => 'superadmin',
                        'status' => 'active',
                    ],
                    'occurred_at' => now(),
                ]);

                $log->subject()->associate($user);

                $log->save();

                return $user;
            }
        );

        if ($user === null) {
            $this->error(
                'Akun Superadmin sudah dibuat oleh proses lain.'
            );

            return self::FAILURE;
        }

        $this->newLine();

        $this->info(
            'Akun Superadmin berhasil dibuat.'
        );

        $this->table(
            ['Informasi', 'Nilai'],
            [
                ['ID', $user->id],
                ['Nama', $user->name],
                ['Email', $user->email],
                ['Role', $user->role->display_name],
                ['Status', $user->status],
            ]
        );

        return self::SUCCESS;
    }
}
