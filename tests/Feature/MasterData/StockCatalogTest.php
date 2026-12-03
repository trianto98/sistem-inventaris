<?php

namespace Tests\Feature\MasterData;

use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Tests\Feature\Database\DatabaseTestCase;

class StockCatalogTest extends DatabaseTestCase
{
    private const R = 'admin.master-data.stocks.';

    public function test_admin_pages(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->get(route(self::R.'index'))->assertOk();
        $this->get(route(self::R.'create'))->assertOk();
        $this->get(route(self::R.'show', $this->findStock()))->assertOk();
        $this->get(route('admin.master-data.stock-movements.index'))->assertOk();
    }

    public function test_user_cannot_mutate_stock(): void
    {
        $this->actingAs($this->createUser());
        $stock = $this->findStock();
        $this->get(route(self::R.'index'))->assertForbidden();
        $this->post(route(self::R.'mutate', $stock), ['type' => 'stock_in', 'quantity' => 1, 'notes' => 'Test'])->assertForbidden();
        $this->patch(route(self::R.'update', $stock), ['minimum_stock' => 3])->assertForbidden();
        $this->post(route(self::R.'store'), [])->assertForbidden();
        $this->get(route('admin.master-data.stock-movements.index'))->assertForbidden();
    }

    public function test_opening_and_duplicate(): void
    {
        $this->actingAs($this->createUser('admin'));
        $item = Item::where('code', 'ITM-001')->firstOrFail();
        $warehouse = Warehouse::where('code', 'WH-003')->firstOrFail();
        $data = ['item_id' => $item->id, 'warehouse_id' => $warehouse->id, 'quantity' => 0, 'minimum_stock' => 2, 'notes' => 'Saldo awal'];
        $this->post(route(self::R.'store'), $data)->assertSessionHasNoErrors();
        $stock = Stock::where('item_id', $item->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame(0, $stock->quantity_total);
        $this->assertDatabaseHas('stock_movements', ['stock_id' => $stock->id, 'type' => 'opening', 'total_after' => 0]);
        $this->post(route(self::R.'store'), $data)->assertSessionHasErrors('item_id');
    }

    public function test_movements_preserve_allocated_quantity(): void
    {
        $this->actingAs($this->createUser('admin'));
        $stock = $this->findStock();
        $stock->update(['quantity_available' => 7]);
        foreach ([['stock_in', 5, 15, 12], ['stock_out', 2, 13, 10], ['adjustment', 8, 8, 5]] as [$type,$qty,$total,$available]) {
            $this->post(route(self::R.'mutate', $stock), ['type' => $type, 'quantity' => $qty, 'notes' => 'Test'])->assertSessionHasNoErrors();
            $this->assertSame($total, $stock->fresh()->quantity_total);
            $this->assertSame($available, $stock->fresh()->quantity_available);
            $this->assertDatabaseHas('stock_movements', ['stock_id' => $stock->id, 'type' => $type, 'total_after' => $total, 'available_after' => $available]);
        }
        $this->assertDatabaseHas('activity_logs', ['action' => 'stock_adjustment', 'subject_id' => $stock->id]);
    }

    public function test_invalid_mutations_do_not_change_balances(): void
    {
        $this->actingAs($this->createUser('admin'));
        $stock = $this->findStock();
        $count = StockMovement::count();
        foreach ([['stock_out', 11], ['stock_in', 0], ['adjustment', 10], ['stock_in', 2147483647]] as [$type,$qty]) {
            $this->post(route(self::R.'mutate', $stock), ['type' => $type, 'quantity' => $qty, 'notes' => 'Test'])->assertSessionHasErrors('quantity');
        }
        $this->assertSame(10, $stock->fresh()->quantity_available);
        $this->assertSame($count, StockMovement::count());
    }

    public function test_minimum_change_does_not_create_movement(): void
    {
        $this->actingAs($this->createUser('admin'));
        $stock = $this->findStock();
        $count = StockMovement::count();
        $this->patch(route(self::R.'update', $stock), ['minimum_stock' => 9, 'quantity_total' => 999])->assertSessionHasNoErrors();
        $this->assertSame(9, $stock->fresh()->minimum_stock);
        $this->assertSame(10, $stock->fresh()->quantity_total);
        $this->assertSame($count, StockMovement::count());
    }

    public function test_inactive_parent_blocks_mutation(): void
    {
        $this->actingAs($this->createUser('admin'));
        $stock = $this->findStock();
        $stock->warehouse->update(['is_active' => false]);
        $this->post(route(self::R.'mutate', $stock), ['type' => 'stock_in', 'quantity' => 1, 'notes' => 'Test'])->assertSessionHasErrors('stock');
    }

    public function test_catalog_active_roles_and_guest(): void
    {
        $this->get(route('catalog.index'))->assertRedirect(route('login'));
        foreach (['user', 'admin', 'superadmin'] as $role) {
            $this->actingAs($this->createUser($role))->get(route('catalog.index'))->assertOk()->assertSee('Laptop ThinkPad');
        }
    }

    public function test_catalog_excludes_inactive_records(): void
    {
        $this->actingAs($this->createUser());
        $stock = $this->findStock();
        $item = $stock->item;
        $stock->warehouse->update(['is_active' => false]);
        $this->get(route('catalog.index'))->assertOk()->assertViewHas('items', fn ($items) => (int) $items->firstWhere('id', $item->id)->available_quantity === 15);
        $item->category->update(['is_active' => false]);
        $this->get(route('catalog.show', $item))->assertNotFound();
        $this->get(route('catalog.photo', $item))->assertNotFound();
    }

    public function test_catalog_detail_is_read_only(): void
    {
        $this->actingAs($this->createUser());
        $stock = $this->findStock();
        $before = StockMovement::count();
        $this->get(route('catalog.show', $stock->item))->assertOk()->assertSee('Gudang Utama');
        $this->assertSame($before, StockMovement::count());
        $this->assertSame(10, $stock->fresh()->quantity_available);
    }
}
