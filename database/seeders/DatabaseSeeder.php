<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
            $this->call([
                CategorySeeder::class,
                WarehouseSeeder::class,
                ItemSeeder::class,
                StockSeeder::class,
            ]);
        }
    }
}
