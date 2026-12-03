<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    public function forSuperadmin(User $user): array
    {
        abort_unless(
            $user->isActive() && $user->isSuperadmin(),
            403
        );

        return [
            'statistics' => $this->getStatistics(),
            'warehouseStocks' => $this->getWarehouseStocks(),
            'userStatuses' => $this->getUserStatuses(),
            'attention' => $this->getAttention(),
            'recentActivities' => $this->getRecentActivities(),
        ];
    }

    public function forAdmin(User $user): array
    {
        abort_unless(
            $user->isActive() && $user->isAdmin(),
            403
        );

        $statistics = $this->getStatistics();

        return [
            'statistics' => [
                'active_items' => $statistics['active_items'],
                'available_quantity' => $statistics['available_quantity'],
                'active_warehouses' => $statistics['active_warehouses'],
                'active_loans' => $statistics['active_loans'],
            ],

            'warehouseStocks' => $this->getWarehouseStocks(),

            'attention' => $this->getAttention(),

            'stockAlerts' => $this->getStockAlerts(),
        ];
    }

    public function forUser(User $user): array
    {
        abort_unless(
            $user->isActive() && $user->isUser(),
            403
        );

        // Only loans belonging to the authenticated user.
        $loans = Loan::query()
            ->where('user_id', $user->id);

        // Only returns belonging to the authenticated user
        // and their own loans.
        $returns = ItemReturn::query()
            ->where('user_id', $user->id)
            ->whereHas(
                'loan',
                fn (Builder $query) => $query->where('user_id', $user->id)
            );

        $availableItems = $this->availableItemQuery();

        $today = today()->toDateString();

        $dueSoonDate = today()
            ->addDays(3)
            ->toDateString();

        return [
            'statistics' => [
                'available_items' => (clone $availableItems)
                    ->count(),

                'active_loans' => (clone $loans)
                    ->outstanding()
                    ->count(),

                'pending_loans' => (clone $loans)
                    ->pending()
                    ->count(),

                'completed_loans' => (clone $loans)
                    ->where('status', 'returned')
                    ->count(),
            ],

            'attention' => [
                'overdue_loans' => (clone $loans)
                    ->overdue()
                    ->count(),

                'due_soon_loans' => (clone $loans)
                    ->outstanding()
                    ->whereBetween('due_date', [
                        $today,
                        $dueSoonDate,
                    ])
                    ->count(),

                'pending_returns' => (clone $returns)
                    ->pending()
                    ->count(),
            ],

            'activeLoans' => (clone $loans)
                ->outstanding()
                ->orderBy('due_date')
                ->orderBy('id')
                ->limit(5)
                ->get([
                    'id',
                    'loan_number',
                    'loan_date',
                    'due_date',
                    'purpose',
                    'status',
                ]),

            'availableItems' => $this
                ->getAvailableItems(),

            'recentLoans' => (clone $loans)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get([
                    'id',
                    'loan_number',
                    'loan_date',
                    'due_date',
                    'purpose',
                    'status',
                ]),
        ];
    }

    protected function activeStockQuery(): Builder
    {
        return Stock::query()
            ->whereHas('item', function (Builder $query) {
                $query->where('is_active', true)
                    ->whereHas(
                        'category',
                        fn (Builder $category) => $category->where('is_active', true)
                    );
            })
            ->whereHas(
                'warehouse',
                fn (Builder $query) => $query->where('is_active', true)
            );
    }

    protected function pendingAccountQuery(): Builder
    {
        return User::query()
            ->where('status', 'pending')
            ->whereHas(
                'role',
                fn (Builder $query) => $query->where('name', 'user')
            );
    }

    protected function getStatistics(): array
    {
        return [
            'active_items' => Item::query()
                ->active()
                ->whereHas(
                    'category',
                    fn (Builder $query) => $query->where('is_active', true)
                )
                ->count(),

            'available_quantity' => (int) $this
                ->activeStockQuery()
                ->sum('quantity_available'),

            'active_warehouses' => Warehouse::query()
                ->active()
                ->count(),

            'active_loans' => Loan::query()
                ->outstanding()
                ->count(),

            'pending_accounts' => $this
                ->pendingAccountQuery()
                ->count(),

            'active_users' => User::query()
                ->where('status', 'active')
                ->count(),
        ];
    }

    protected function getWarehouseStocks()
    {
        return Warehouse::query()
            ->active()
            ->withSum([
                'stocks as available_quantity' => function (Builder $query) {
                    $query->whereHas(
                        'item',
                        function (Builder $item) {
                            $item->where('is_active', true)
                                ->whereHas(
                                    'category',
                                    fn (Builder $category) => $category->where(
                                        'is_active',
                                        true
                                    )
                                );
                        }
                    );
                },
            ], 'quantity_available')
            ->orderBy('name')
            ->get()
            ->sortByDesc(
                fn (Warehouse $warehouse) => (int) $warehouse->available_quantity
            )
            ->values();
    }

    protected function getUserStatuses(): array
    {
        $counts = User::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'active' => (int) ($counts['active'] ?? 0),
            'pending' => (int) ($counts['pending'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
            'inactive' => (int) ($counts['inactive'] ?? 0),

            'other' => (int) $counts
                ->except([
                    'active',
                    'pending',
                    'rejected',
                    'inactive',
                ])
                ->sum(),
        ];
    }

    protected function getAttention(): array
    {
        $stocks = $this->activeStockQuery();

        return [
            'pending_accounts' => $this
                ->pendingAccountQuery()
                ->count(),

            'pending_loans' => Loan::query()
                ->pending()
                ->count(),

            'pending_returns' => ItemReturn::query()
                ->pending()
                ->count(),

            'low_stocks' => (clone $stocks)
                ->where('quantity_available', '>', 0)
                ->whereColumn(
                    'quantity_available',
                    '<=',
                    'minimum_stock'
                )
                ->count(),

            'out_of_stocks' => (clone $stocks)
                ->where('quantity_available', 0)
                ->count(),

            'overdue_loans' => Loan::query()
                ->overdue()
                ->count(),
        ];
    }

    protected function getRecentActivities()
    {
        return ActivityLog::query()
            ->select([
                'id',
                'actor_id',
                'module',
                'action',
                'occurred_at',
            ])
            ->with('actor:id,name')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();
    }

    protected function getStockAlerts()
    {
        return $this->activeStockQuery()
            ->select([
                'id',
                'item_id',
                'warehouse_id',
                'quantity_total',
                'quantity_available',
                'minimum_stock',
            ])
            ->with([
                'item:id,code,name,unit',
                'warehouse:id,code,name',
            ])
            ->where(function (Builder $query) {
                $query->where('quantity_available', 0)
                    ->orWhereColumn(
                        'quantity_available',
                        '<=',
                        'minimum_stock'
                    );
            })
            ->orderByRaw(
                'CASE WHEN quantity_available = 0
                    THEN 0 ELSE 1 END'
            )
            ->orderBy('quantity_available')
            ->orderBy('id')
            ->limit(10)
            ->get();
    }

    protected function availableItemQuery(): Builder
    {
        return Item::query()
            ->active()
            ->whereIn(
                'id',
                $this->activeStockQuery()
                    ->where('quantity_available', '>', 0)
                    ->select('item_id')
            );
    }

    protected function getAvailableItems()
    {
        return $this->availableItemQuery()
            ->select([
                'id',
                'category_id',
                'code',
                'name',
                'unit',
            ])
            ->with('category:id,name')
            ->withSum([
                'stocks as available_quantity' => function (Builder $query) {
                    $query->where(
                        'quantity_available',
                        '>',
                        0
                    )
                        ->whereHas(
                            'warehouse',
                            fn (Builder $warehouse) => $warehouse->where(
                                'is_active',
                                true
                            )
                        );
                },
            ], 'quantity_available')
            ->orderBy('code')
            ->orderBy('id')
            ->limit(6)
            ->get();
    }
}
