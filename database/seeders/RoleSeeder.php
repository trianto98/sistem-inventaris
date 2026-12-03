<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'superadmin',
                'display_name' => 'Super Administrator',
                'description' => 'Pengelola seluruh sistem.',
            ],
            [
                'name' => 'admin',
                'display_name' => 'Administrator',
                'description' => 'Pengelola inventaris dan transaksi.',
            ],
            [
                'name' => 'user',
                'display_name' => 'User',
                'description' => 'Pengguna yang dapat meminjam barang.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
