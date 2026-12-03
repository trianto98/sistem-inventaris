<?php

namespace Tests\Feature\MasterData;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Database\DatabaseTestCase;

class ItemManagementTest extends DatabaseTestCase
{
    private const ROUTE = 'admin.master-data.items.';

    private function payload(array $overrides = []): array
    {
        return array_replace(['code' => 'TEST-ITEM', 'name' => 'Data pengujian', 'description' => 'Test', 'is_active' => '1', 'category_id' => Category::where('code', 'CAT-001')->firstOrFail()->id, 'unit' => 'unit', 'brand' => 'Test'], $overrides);
    }

    public function test_admin_can_open_pages(): void
    {
        $this->actingAs($this->createUser('admin'));
        $record = Item::firstOrFail();
        $this->get(route(self::ROUTE.'index'))->assertOk();
        $this->get(route(self::ROUTE.'create'))->assertOk();
        $this->get(route(self::ROUTE.'show', $record))->assertOk();
        $this->get(route(self::ROUTE.'edit', $record))->assertOk();
    }

    public function test_user_cannot_mutate_records(): void
    {
        $this->actingAs($this->createUser('user'));
        $record = Item::firstOrFail();
        $this->get(route(self::ROUTE.'index'))->assertForbidden();
        $this->post(route(self::ROUTE.'store'), $this->payload())->assertForbidden();
        $this->patch(route(self::ROUTE.'update', $record), $this->payload())->assertForbidden();
        $this->delete(route(self::ROUTE.'destroy', $record))->assertForbidden();
    }

    public function test_crud_and_audit(): void
    {
        $this->actingAs($this->createUser('superadmin'));
        $this->post(route(self::ROUTE.'store'), $this->payload())->assertSessionHasNoErrors();
        $record = Item::where('code', 'TEST-ITEM')->firstOrFail();
        $this->patch(route(self::ROUTE.'update', $record), $this->payload(['is_active' => '0', 'name' => 'Updated']))->assertSessionHasNoErrors();
        $this->assertFalse($record->fresh()->is_active);
        $this->delete(route(self::ROUTE.'destroy', $record))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('items', ['id' => $record->id]);
        foreach (['created', 'updated', 'deleted'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => 'item_'.$action, 'subject_id' => $record->id]);
        }
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->post(route(self::ROUTE.'store'), $this->payload(['code' => strtolower(Item::firstOrFail()->code)]))->assertSessionHasErrors('code');
    }

    public function test_used_record_cannot_be_deleted(): void
    {
        $this->actingAs($this->createUser('admin'));
        $record = Item::whereHas('stocks')->firstOrFail();
        $record->update(['is_active' => false]);
        $this->delete(route(self::ROUTE.'destroy', $record))->assertSessionHasErrors('record');
        $this->assertDatabaseHas('items', ['id' => $record->id]);
    }

    public function test_allocated_stock_blocks_deactivation(): void
    {
        $this->actingAs($this->createUser('admin'));
        $stock = $this->findStock();
        $stock->update(['quantity_available' => $stock->quantity_total - 1]);
        $record = $stock->item;
        $data = $record->only(['code', 'name', 'description', 'is_active', 'category_id', 'brand', 'unit']);
        $data['is_active'] = '0';
        $this->patch(route(self::ROUTE.'update', $record), $data)->assertSessionHasErrors('is_active');
        $this->assertTrue($record->fresh()->is_active);
    }

    public function test_photo_upload_replace_and_remove(): void
    {
        Storage::fake('local');
        $this->actingAs($this->createUser('admin'));
        $this->post(route(self::ROUTE.'store'), $this->payload(['photo' => UploadedFile::fake()->image('item.png')]))->assertSessionHasNoErrors();
        $record = Item::where('code', 'TEST-ITEM')->firstOrFail();
        $old = $record->image;
        Storage::disk('local')->assertExists($old);
        $this->get(route(self::ROUTE.'photo', $record))->assertOk();
        $this->patch(route(self::ROUTE.'update', $record), $this->payload(['photo' => UploadedFile::fake()->image('new.png')]))->assertSessionHasNoErrors();
        $new = $record->fresh()->image;
        $this->assertNotSame($old, $new);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);
        $this->patch(route(self::ROUTE.'update', $record), $this->payload(['remove_photo' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($record->fresh()->image);
        Storage::disk('local')->assertMissing($new);
    }

    public function test_non_image_is_rejected(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->post(route(self::ROUTE.'store'), $this->payload(['photo' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')]))->assertSessionHasErrors('photo');
    }
}
