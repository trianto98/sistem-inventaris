<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        $stocks = [
            ['ITM-001', 'WH-001', 10, 3],
            ['ITM-001', 'WH-002', 15, 5],
            ['ITM-002', 'WH-002', 12, 3],
            ['ITM-003', 'WH-001', 5, 2],
            ['ITM-004', 'WH-001', 3, 1],
            ['ITM-005', 'WH-002', 8, 2],
            ['ITM-006', 'WH-002', 2, 2],
            ['ITM-007', 'WH-002', 50, 10],
            ['ITM-007', 'WH-003', 25, 5],
            ['ITM-008', 'WH-001', 4, 2],
            ['ITM-009', 'WH-003', 0, 1],
            ['ITM-010', 'WH-003', 20, 5],
        ];

        DB::transaction(function () use ($stocks) {
            foreach (
                $stocks as [
                    $itemCode,
                    $warehouseCode,
                    $quantity,
                    $minimum
                ]
            ) {
                $item = Item::where('code', $itemCode)
                    ->firstOrFail();

                $warehouse = Warehouse::where(
                    'code',
                    $warehouseCode
                )->firstOrFail();

                $stock = Stock::firstOrCreate(
                    [
                        'item_id' => $item->id,
                        'warehouse_id' => $warehouse->id,
                    ],
                    [
                        'quantity_total' => $quantity,
                        'quantity_available' => $quantity,
                        'minimum_stock' => $minimum,
                    ]
                );

                if ($stock->wasRecentlyCreated) {
                    $stock->movements()->create([
                        'type' => StockMovementType::Opening,
                        'total_before' => 0,
                        'total_after' => $stock->quantity_total,
                        'available_before' => 0,
                        'available_after' => $stock->quantity_available,
                        'notes' => 'Saldo awal dari StockSeeder.',
                        'occurred_at' => now(),
                    ]);
                }
            }
        });
    }
}
