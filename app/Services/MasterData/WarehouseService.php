<?php

namespace App\Services\MasterData;

use App\Models\ActivityLog;
use App\Models\LoanDetail;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseService
{
    private const FIELDS = ['code', 'name', 'description', 'is_active', 'location'];

    public function __construct(private MasterDataAccess $access) {}

    public function save(User $actor, array $data, ?Warehouse $record = null, ?string $ip = null, ?string $agent = null): Warehouse
    {
        $newPath = null;
        $oldPath = null;
        try {
            $result = DB::transaction(function () use ($actor, $data, $record, $ip, $agent, &$newPath, &$oldPath) {
                $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
                $this->access->authorize($actor);

                $current = $record ? Warehouse::query()->lockForUpdate()->findOrFail($record->id) : new Warehouse;
                $creating = ! $current->exists;
                $old = $creating ? null : $current->only(self::FIELDS);

                $current->fill(Arr::only($data, self::FIELDS));
                if (! $creating && $current->isDirty('is_active') && ! $current->is_active) {
                    $this->ensureCanDeactivate($current);
                }

                if ($creating || $current->isDirty()) {
                    $current->save();
                    $this->log($actor, $current, $creating ? 'warehouse_created' : 'warehouse_updated', $old, $current->only(self::FIELDS), $ip, $agent);
                }

                return $current;
            });
        } catch (\Throwable $exception) {

            if ($exception instanceof UniqueConstraintViolationException && Warehouse::where('code', $data['code'])->when($record, fn ($q) => $q->where('id', '!=', $record->id))->exists()) {
                throw ValidationException::withMessages(['code' => 'Kode sudah digunakan.']);
            }
            throw $exception;
        }

        return $result;
    }

    public function delete(User $actor, Warehouse $record, ?string $ip = null, ?string $agent = null): void
    {
        $path = DB::transaction(function () use ($actor, $record, $ip, $agent) {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->access->authorize($actor);
            $current = Warehouse::query()->lockForUpdate()->findOrFail($record->id);
            if ($current->is_active || $current->stocks()->exists()) {
                throw ValidationException::withMessages(['record' => 'Data harus nonaktif dan tidak memiliki record stok.']);
            }
            $this->log($actor, $current, 'warehouse_deleted', $current->only(self::FIELDS), null, $ip, $agent);
            $current->delete();

            return null;
        });

    }

    private function ensureCanDeactivate(Warehouse $record): void
    {
        if ($record->stocks()->whereColumn('quantity_total', '>', 'quantity_available')->exists()
            || LoanDetail::query()->whereHas('stock', fn ($q) => $q->where('warehouse_id', $record->id))->whereHas('loan', fn ($q) => $q->whereIn('status', ['pending', 'approved', 'partially_returned']))->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Masih terdapat peminjaman yang belum selesai.']);
        }
    }

    private function log(User $actor, Warehouse $record, string $action, ?array $old, ?array $new, ?string $ip, ?string $agent): void
    {
        ActivityLog::create(['actor_id' => $actor->id, 'module' => 'master_data', 'action' => $action, 'description' => 'Perubahan master gudang.', 'subject_type' => $record->getMorphClass(), 'subject_id' => $record->id, 'old_values' => $old, 'new_values' => $new, 'ip_address' => $ip, 'user_agent' => $agent, 'occurred_at' => now()]);
    }
}
