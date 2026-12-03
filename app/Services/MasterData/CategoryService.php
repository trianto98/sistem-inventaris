<?php

namespace App\Services\MasterData;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\LoanDetail;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    private const FIELDS = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    public function __construct(
        private MasterDataAccess $access
    ) {}

    public function create(
        User $actor,
        array $data,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): Category {
        try {
            return DB::transaction(function () use (
                $actor,
                $data,
                $ipAddress,
                $userAgent
            ) {
                $actor = $this->lockActor($actor);

                $category = Category::create(
                    Arr::only($data, self::FIELDS)
                );

                $this->writeLog(
                    actor: $actor,
                    category: $category,
                    action: 'category_created',
                    description: 'Kategori barang ditambahkan.',
                    oldValues: null,
                    newValues: $category->only(self::FIELDS),
                    ipAddress: $ipAddress,
                    userAgent: $userAgent
                );

                return $category;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $this->handleDuplicate($data);

            throw $exception;
        }
    }

    public function update(
        User $actor,
        Category $category,
        array $data,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): Category {
        try {
            return DB::transaction(function () use (
                $actor,
                $category,
                $data,
                $ipAddress,
                $userAgent
            ) {
                $actor = $this->lockActor($actor);

                $category = Category::query()
                    ->lockForUpdate()
                    ->findOrFail($category->getKey());

                $oldValues = $category->only(self::FIELDS);

                $category->fill(
                    Arr::only($data, self::FIELDS)
                );

                if (
                    $category->isDirty('is_active')
                    && ! $category->is_active
                ) {
                    $this->ensureCanDeactivate($category);
                }

                if (! $category->isDirty()) {
                    return $category;
                }

                $category->save();

                $this->writeLog(
                    actor: $actor,
                    category: $category,
                    action: 'category_updated',
                    description: 'Data kategori barang diperbarui.',
                    oldValues: $oldValues,
                    newValues: $category->only(self::FIELDS),
                    ipAddress: $ipAddress,
                    userAgent: $userAgent
                );

                return $category;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $this->handleDuplicate(
                $data,
                $category->getKey()
            );

            throw $exception;
        }
    }

    public function delete(
        User $actor,
        Category $category,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        DB::transaction(function () use (
            $actor,
            $category,
            $ipAddress,
            $userAgent
        ) {
            $actor = $this->lockActor($actor);

            $category = Category::query()
                ->lockForUpdate()
                ->findOrFail($category->getKey());

            if ($category->is_active) {
                throw ValidationException::withMessages([
                    'category' => 'Nonaktifkan kategori sebelum menghapusnya.',
                ]);
            }

            if ($category->items()->exists()) {
                throw ValidationException::withMessages([
                    'category' => 'Kategori masih digunakan oleh barang dan tidak dapat dihapus.',
                ]);
            }

            $oldValues = $category->only(self::FIELDS);

            $this->writeLog(
                actor: $actor,
                category: $category,
                action: 'category_deleted',
                description: 'Kategori barang dihapus.',
                oldValues: $oldValues,
                newValues: null,
                ipAddress: $ipAddress,
                userAgent: $userAgent
            );

            $category->delete();
        }, 3);
    }

    private function ensureCanDeactivate(
        Category $category
    ): void {
        $hasAllocatedStock = Stock::query()
            ->whereHas('item', function ($query) use ($category) {
                $query->where(
                    'category_id',
                    $category->id
                );
            })
            ->whereColumn(
                'quantity_total',
                '>',
                'quantity_available'
            )
            ->exists();

        $hasUnfinishedLoans = LoanDetail::query()
            ->whereHas(
                'stock.item',
                function ($query) use ($category) {
                    $query->where(
                        'category_id',
                        $category->id
                    );
                }
            )
            ->whereHas('loan', function ($query) {
                $query->whereIn('status', [
                    'pending',
                    'approved',
                    'partially_returned',
                ]);
            })
            ->exists();

        if ($hasAllocatedStock || $hasUnfinishedLoans) {
            throw ValidationException::withMessages([
                'is_active' => 'Kategori tidak dapat dinonaktifkan karena masih memiliki peminjaman yang belum selesai.',
            ]);
        }
    }

    private function lockActor(User $actor): User
    {
        $actor = User::query()
            ->lockForUpdate()
            ->findOrFail($actor->getKey());

        $this->access->authorize($actor);

        return $actor;
    }

    private function handleDuplicate(
        array $data,
        ?int $ignoreId = null
    ): void {
        $errors = [];

        foreach (['code', 'name'] as $field) {
            if (! isset($data[$field])) {
                continue;
            }

            $query = Category::query()
                ->where($field, $data[$field]);

            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }

            if ($query->exists()) {
                $errors[$field] = $field === 'code'
                    ? 'Kode kategori sudah digunakan.'
                    : 'Nama kategori sudah digunakan.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(
                $errors
            );
        }
    }

    private function writeLog(
        User $actor,
        Category $category,
        string $action,
        string $description,
        ?array $oldValues,
        ?array $newValues,
        ?string $ipAddress,
        ?string $userAgent
    ): void {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'module' => 'master_data',
            'action' => $action,
            'description' => $description,

            'subject_type' => $category->getMorphClass(),
            'subject_id' => $category->id,

            'old_values' => $oldValues,
            'new_values' => $newValues,

            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'occurred_at' => now(),
        ]);
    }
}
