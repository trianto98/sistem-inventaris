<?php

namespace Tests\Feature\Database;

use App\Models\Category;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;

class MasterDataTest extends DatabaseTestCase
{
    public function test_master_data_seeders(): void
    {
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('warehouses', 3);
        $this->assertDatabaseCount('items', 10);
        $this->assertDatabaseCount('stocks', 12);

        $this->assertDatabaseHas('roles', [
            'name' => 'superadmin',
        ]);
    }

    public function test_master_data_relationships(): void
    {
        $item = Item::where('code', 'ITM-001')
            ->firstOrFail();

        $this->assertSame(
            'Elektronik',
            $item->category->name
        );

        $this->assertSame(
            2,
            $item->stocks()->count()
        );

        $this->assertSame(
            25,
            (int) $item->stocks()->sum('quantity_total')
        );
    }

    public function test_active_query_scopes(): void
    {
        $this->assertSame(
            5,
            Category::active()->count()
        );

        $this->assertSame(
            3,
            Warehouse::active()->count()
        );

        $this->assertSame(
            10,
            Item::active()->count()
        );
    }

    public function test_stock_quantities(): void
    {
        $this->assertSame(
            154,
            (int) Stock::sum('quantity_total')
        );

        $this->assertSame(
            154,
            (int) Stock::sum('quantity_available')
        );

        $this->assertSame(
            2,
            Stock::lowStock()->count()
        );

        $this->assertSame(
            1,
            Stock::outOfStock()->count()
        );
    }

    public function test_negative_stock_is_rejected(): void
    {
        $stock = $this->findStock();

        $this->assertDatabaseError(
            '23514',
            fn () => $stock->update([
                'quantity_available' => -1,
            ])
        );
    }

    public function test_available_stock_cannot_exceed_total(): void
    {
        $stock = $this->findStock();

        $this->assertDatabaseError(
            '23514',
            fn () => $stock->update([
                'quantity_available' => $stock->quantity_total + 1,
            ])
        );
    }

    public function test_duplicate_stock_is_rejected(): void
    {
        $stock = $this->findStock();

        $this->assertDatabaseError(
            '23505',
            fn () => Stock::create([
                'item_id' => $stock->item_id,
                'warehouse_id' => $stock->warehouse_id,
                'quantity_total' => 1,
                'quantity_available' => 1,
                'minimum_stock' => 0,
            ])
        );
    }

    public function test_used_category_cannot_be_deleted(): void
    {
        $category = Category::where(
            'code',
            'CAT-001'
        )->firstOrFail();

        $this->assertDatabaseError(
            '23503',
            fn () => $category->delete()
        );
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed();

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('warehouses', 3);
        $this->assertDatabaseCount('items', 10);
        $this->assertDatabaseCount('stocks', 12);
        $this->assertDatabaseCount('stock_movements', 12);
    }

    public function test_opening_balance_is_consistent(): void
    {
        $this->assertSame(
            154,
            StockMovement::all()->sum('total_delta')
        );

        $this->assertSame(
            154,
            StockMovement::all()->sum('available_delta')
        );
    }
}
