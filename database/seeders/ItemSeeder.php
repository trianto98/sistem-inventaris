<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['ITM-001', 'Laptop ThinkPad', 'CAT-001', 'Lenovo'],
            ['ITM-002', 'Monitor 24 Inch', 'CAT-001', 'Dell'],
            ['ITM-003', 'Printer', 'CAT-002', 'Epson'],
            ['ITM-004', 'Scanner', 'CAT-002', 'Canon'],
            ['ITM-005', 'Router', 'CAT-003', 'MikroTik'],
            ['ITM-006', 'Network Switch', 'CAT-003', 'Cisco'],
            ['ITM-007', 'Kabel LAN', 'CAT-003', null],
            ['ITM-008', 'Proyektor', 'CAT-004', 'Epson'],
            ['ITM-009', 'Kamera Digital', 'CAT-004', 'Canon'],
            ['ITM-010', 'Kursi Kantor', 'CAT-005', null],
        ];

        foreach ($items as [$code, $name, $categoryCode, $brand]) {
            $category = Category::where('code', $categoryCode)
                ->firstOrFail();

            Item::firstOrCreate(
                ['code' => $code],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'brand' => $brand,
                    'description' => 'Data contoh '.$name,
                    'unit' => $code === 'ITM-007' ? 'pcs' : 'unit',
                    'is_active' => true,
                ]
            );
        }
    }
}
