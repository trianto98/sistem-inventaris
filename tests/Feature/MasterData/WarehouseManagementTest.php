<?php

namespace Tests\Feature\MasterData;

use App\Models\Warehouse;
use Tests\Feature\Database\DatabaseTestCase;

class WarehouseManagementTest extends DatabaseTestCase
{
    private const ROUTE = 'admin.master-data.warehouses.';

    private function payload(array $overrides = []): array
    {
        return array_replace(['code' => 'TEST-WAREHOUSE', 'name' => 'Data pengujian', 'description' => 'Test', 'is_active' => '1', 'location' => 'Lokasi pengujian'], $overrides);
    }

    public function test_admin_can_open_pages(): void
    {
        $this->actingAs($this->createUser('admin'));
        $record = Warehouse::firstOrFail();
        $this->get(route(self::ROUTE.'index'))->assertOk();
        $this->get(route(self::ROUTE.'create'))->assertOk();
        $this->get(route(self::ROUTE.'show', $record))->assertOk();
        $this->get(route(self::ROUTE.'edit', $record))->assertOk();
    }

    public function test_user_cannot_mutate_records(): void
    {
        $this->actingAs($this->createUser('user'));
        $record = Warehouse::firstOrFail();
        $this->get(route(self::ROUTE.'index'))->assertForbidden();
        $this->post(route(self::ROUTE.'store'), $this->payload())->assertForbidden();
        $this->patch(route(self::ROUTE.'update', $record), $this->payload())->assertForbidden();
        $this->delete(route(self::ROUTE.'destroy', $record))->assertForbidden();
    }

    public function test_crud_and_audit(): void
    {
        $this->actingAs($this->createUser('superadmin'));
        $this->post(route(self::ROUTE.'store'), $this->payload())->assertSessionHasNoErrors();
        $record = Warehouse::where('code', 'TEST-WAREHOUSE')->firstOrFail();
        $this->patch(route(self::ROUTE.'update', $record), $this->payload(['is_active' => '0', 'name' => 'Updated']))->assertSessionHasNoErrors();
        $this->assertFalse($record->fresh()->is_active);
        $this->delete(route(self::ROUTE.'destroy', $record))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('warehouses', ['id' => $record->id]);
        foreach (['created', 'updated', 'deleted'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => 'warehouse_'.$action, 'subject_id' => $record->id]);
        }
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->post(route(self::ROUTE.'store'), $this->payload(['code' => strtolower(Warehouse::firstOrFail()->code)]))->assertSessionHasErrors('code');
    }

    public function test_used_record_cannot_be_deleted(): void
    {
        $this->actingAs($this->createUser('admin'));
        $record = Warehouse::whereHas('stocks')->firstOrFail();
        $record->update(['is_active' => false]);
        $this->delete(route(self::ROUTE.'destroy', $record))->assertSessionHasErrors('record');
        $this->assertDatabaseHas('warehouses', ['id' => $record->id]);
    }

    public function test_allocated_stock_blocks_deactivation(): void
    {
        $this->actingAs($this->createUser('admin'));
        $stock = $this->findStock();
        $stock->update(['quantity_available' => $stock->quantity_total - 1]);
        $record = $stock->warehouse;
        $data = $record->only(['code', 'name', 'description', 'is_active', 'location']);
        $data['is_active'] = '0';
        $this->patch(route(self::ROUTE.'update', $record), $data)->assertSessionHasErrors('is_active');
        $this->assertTrue($record->fresh()->is_active);
    }
}
