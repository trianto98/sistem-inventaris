<?php

namespace App\Services\MasterData;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function __construct(private MasterDataAccess $access) {}

    private function actor(User $actor): User
    {
        $actor = User::lockForUpdate()->findOrFail($actor->id);
        $this->access->authorize($actor);

        return $actor;
    }

    private function parents(int $itemId, int $warehouseId, bool $active): void
    {
        $item = Item::lockForUpdate()->findOrFail($itemId);
        $category = Category::lockForUpdate()->findOrFail($item->category_id);
        $warehouse = Warehouse::lockForUpdate()->findOrFail($warehouseId);
        if ($active && (! $item->is_active || ! $category->is_active || ! $warehouse->is_active)) {
            throw ValidationException::withMessages(['stock' => 'Barang, kategori dan gudang harus aktif.']);
        }
    }

    private function log(User $actor, Stock $stock, string $action, ?array $old, ?string $ip, ?string $agent): void
    {
        ActivityLog::create(['actor_id' => $actor->id, 'module' => 'master_data', 'action' => $action, 'description' => 'Perubahan stok inventaris.', 'subject_type' => $stock->getMorphClass(), 'subject_id' => $stock->id, 'old_values' => $old, 'new_values' => $stock->only(['item_id', 'warehouse_id', 'quantity_total', 'quantity_available', 'minimum_stock']), 'ip_address' => $ip, 'user_agent' => $agent, 'occurred_at' => now()]);
    }

    private function movement(User $actor, Stock $stock, string $type, int $beforeTotal, int $beforeAvailable, string $notes): void
    {
        StockMovement::create(['stock_id' => $stock->id, 'actor_id' => $actor->id, 'type' => $type, 'total_before' => $beforeTotal, 'total_after' => $stock->quantity_total, 'available_before' => $beforeAvailable, 'available_after' => $stock->quantity_available, 'notes' => $notes, 'occurred_at' => now()]);
    }

    public function create(User $actor, array $data, ?string $ip = null, ?string $agent = null): Stock
    {
        try {
            return DB::transaction(function () use ($actor, $data, $ip, $agent) {
                $actor = $this->actor($actor);
                $this->parents((int) $data['item_id'], (int) $data['warehouse_id'], true);
                if (Stock::where('item_id', $data['item_id'])->where('warehouse_id', $data['warehouse_id'])->exists()) {
                    throw ValidationException::withMessages(['item_id' => 'Kombinasi barang dan gudang sudah ada.']);
                }
                $qty = (int) $data['quantity'];
                $stock = Stock::create(['item_id' => $data['item_id'], 'warehouse_id' => $data['warehouse_id'], 'quantity_total' => $qty, 'quantity_available' => $qty, 'minimum_stock' => $data['minimum_stock']]);
                $this->movement($actor, $stock, 'opening', 0, 0, $data['notes']);
                $this->log($actor, $stock, 'stock_created', null, $ip, $agent);

                return $stock;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (Stock::where('item_id', $data['item_id'])->where('warehouse_id', $data['warehouse_id'])->exists()) {
                throw ValidationException::withMessages(['item_id' => 'Kombinasi barang dan gudang sudah ada.']);
            }
            throw $e;
        }
    }

    public function minimum(User $actor, Stock $stock, int $minimum, ?string $ip = null, ?string $agent = null): void
    {
        DB::transaction(function () use ($actor, $stock, $minimum, $ip, $agent) {
            $actor = $this->actor($actor);
            $stock = Stock::lockForUpdate()->findOrFail($stock->id);
            $old = $stock->only(['item_id', 'warehouse_id', 'quantity_total', 'quantity_available', 'minimum_stock']);
            $stock->minimum_stock = $minimum;
            if ($stock->isDirty()) {
                $stock->save();
                $this->log($actor, $stock, 'stock_minimum_updated', $old, $ip, $agent);
                app(LowStockAlert::class)->check($stock, $stock->quantity_available, (int) $old['minimum_stock']);
            }
        }, 3);
    }

    public function mutate(User $actor, Stock $stock, string $type, int $quantity, string $notes, ?string $ip = null, ?string $agent = null): Stock
    {
        return DB::transaction(function () use ($actor, $stock, $type, $quantity, $notes, $ip, $agent) {
            $actor = $this->actor($actor);
            $this->parents($stock->item_id, $stock->warehouse_id, true);
            $stock = Stock::lockForUpdate()->findOrFail($stock->id);
            $total = $stock->quantity_total;
            $available = $stock->quantity_available;
            $old = $stock->only(['item_id', 'warehouse_id', 'quantity_total', 'quantity_available', 'minimum_stock']);
            if ($quantity < 0 || ($type !== 'adjustment' && $quantity === 0) || trim($notes) === '') {
                throw ValidationException::withMessages(['quantity' => 'Kuantitas atau alasan tidak valid.']);
            }
            $delta = match ($type) {
                'stock_in' => $quantity,'stock_out' => -$quantity,'adjustment' => $quantity - $total,default => throw ValidationException::withMessages(['type' => 'Jenis mutasi tidak valid.'])
            };
            if ($delta === 0 || $available + $delta < 0 || $total + $delta > 2147483647) {
                throw ValidationException::withMessages(['quantity' => 'Saldo tidak valid, tidak berubah, atau melebihi stok tersedia.']);
            }
            $stock->quantity_total = $total + $delta;
            $stock->quantity_available = $available + $delta;
            $stock->save();
            $this->movement($actor, $stock, $type, $total, $available, $notes);
            app(LowStockAlert::class)->check($stock, $available, $stock->minimum_stock);
            $this->log($actor, $stock, 'stock_'.$type, $old, $ip, $agent);

            return $stock;
        }, 3);
    }
}
