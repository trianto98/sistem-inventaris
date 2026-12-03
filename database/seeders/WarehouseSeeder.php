<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            [
                'code' => 'WH-001',
                'name' => 'Gudang Utama',
                'location' => 'Gedung A, Lantai 1',
                'description' => 'Lokasi penyimpanan inventaris utama.',
                'is_active' => true,
            ],
            [
                'code' => 'WH-002',
                'name' => 'Gudang IT',
                'location' => 'Gedung A, Lantai 2',
                'description' => 'Lokasi penyimpanan perangkat teknologi informasi.',
                'is_active' => true,
            ],
            [
                'code' => 'WH-003',
                'name' => 'Gudang Operasional',
                'location' => 'Gedung B, Lantai 1',
                'description' => 'Lokasi penyimpanan peralatan operasional.',
                'is_active' => true,
            ],
        ];

        foreach ($warehouses as $warehouse) {
            Warehouse::firstOrCreate(
                ['code' => $warehouse['code']],
                $warehouse
            );
        }
    }
}
