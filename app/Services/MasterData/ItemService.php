<?php

namespace App\Services\MasterData;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\LoanDetail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ItemService
{
    private const FIELDS = ['code', 'name', 'description', 'is_active', 'category_id', 'brand', 'unit'];

    public function __construct(private MasterDataAccess $access) {}

    public function save(User $actor, array $data, ?Item $record = null, ?string $ip = null, ?string $agent = null): Item
    {
        $newPath = null;
        $oldPath = null;
        try {
            $result = DB::transaction(function () use ($actor, $data, $record, $ip, $agent, &$newPath, &$oldPath) {
                $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
                $this->access->authorize($actor);

                $current = $record ? Item::query()->lockForUpdate()->findOrFail($record->id) : new Item;
                $creating = ! $current->exists;
                $old = $creating ? null : $current->only(self::FIELDS);
                $old = $creating ? null : $current->only([...self::FIELDS, 'image']);
                $category = Category::query()->lockForUpdate()->findOrFail($data['category_id']);
                if (! $category->is_active && ($creating || (int) $current->category_id !== (int) $category->id || (! $current->is_active && (bool) $data['is_active']))) {
                    throw ValidationException::withMessages(['category_id' => 'Pilih kategori aktif.']);
                }
                if (! $creating && $current->stocks()->exists() && ((int) $current->category_id !== (int) $data['category_id'] || $current->unit !== $data['unit'])) {
                    throw ValidationException::withMessages(['category_id' => 'Kategori dan satuan tidak dapat diubah setelah barang memiliki record stok.']);
                }
                $current->fill(Arr::only($data, self::FIELDS));
                if (! $creating && $current->isDirty('is_active') && ! $current->is_active) {
                    $this->ensureCanDeactivate($current);
                }
                $oldPath = $current->image;
                if (isset($data['photo'])) {
                    $newPath = $data['photo']->store('inventory-items', 'local');
                    if (! $newPath) {
                        throw new \RuntimeException('Foto gagal disimpan.');
                    }
                    $current->image = $newPath;
                } elseif (! empty($data['remove_photo'])) {
                    $current->image = null;
                }
                if ($creating || $current->isDirty()) {
                    $current->save();
                    $this->log($actor, $current, $creating ? 'item_created' : 'item_updated', $old, $current->only([...self::FIELDS, 'image']), $ip, $agent);
                }

                return $current;
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            if ($exception instanceof UniqueConstraintViolationException && Item::where('code', $data['code'])->when($record, fn ($q) => $q->where('id', '!=', $record->id))->exists()) {
                throw ValidationException::withMessages(['code' => 'Kode sudah digunakan.']);
            }
            throw $exception;
        }
        if ($oldPath !== $result->image) {
            $this->removeImage($oldPath);
        }

        return $result;
    }

    public function delete(User $actor, Item $record, ?string $ip = null, ?string $agent = null): void
    {
        $path = DB::transaction(function () use ($actor, $record, $ip, $agent) {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->access->authorize($actor);
            $current = Item::query()->lockForUpdate()->findOrFail($record->id);
            if ($current->is_active || $current->stocks()->exists()) {
                throw ValidationException::withMessages(['record' => 'Data harus nonaktif dan tidak memiliki record stok.']);
            }
            $this->log($actor, $current, 'item_deleted', $current->only([...self::FIELDS, 'image']), null, $ip, $agent);
            $current->delete();

            return $current->image;
        });
        $this->removeImage($path);
    }

    private function ensureCanDeactivate(Item $record): void
    {
        if ($record->stocks()->whereColumn('quantity_total', '>', 'quantity_available')->exists()
            || LoanDetail::query()->whereHas('stock', fn ($q) => $q->where('item_id', $record->id))->whereHas('loan', fn ($q) => $q->whereIn('status', ['pending', 'approved', 'partially_returned']))->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Masih terdapat peminjaman yang belum selesai.']);
        }
    }

    private function log(User $actor, Item $record, string $action, ?array $old, ?array $new, ?string $ip, ?string $agent): void
    {
        ActivityLog::create(['actor_id' => $actor->id, 'module' => 'master_data', 'action' => $action, 'description' => 'Perubahan master barang.', 'subject_type' => $record->getMorphClass(), 'subject_id' => $record->id, 'old_values' => $old, 'new_values' => $new, 'ip_address' => $ip, 'user_agent' => $agent, 'occurred_at' => now()]);
    }

    private function removeImage(?string $path): void
    {
        if ($path && preg_match('~^inventory-items/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~iD', $path)) {
            try {
                Storage::disk('local')->delete($path);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }
}
