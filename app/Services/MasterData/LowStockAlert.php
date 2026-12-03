<?php

namespace App\Services\MasterData;

use App\Models\Stock;
use App\Models\User;
use App\Notifications\SystemNotification;

class LowStockAlert
{
    public function check(Stock $stock, int $previousAvailable, int $previousMinimum): void
    {
        if ($previousAvailable <= $previousMinimum || $stock->quantity_available > $stock->minimum_stock) {
            return;
        }
        $stock->load('item.category', 'warehouse');
        if (! $stock->item->is_active || ! $stock->item->category->is_active || ! $stock->warehouse->is_active) {
            return;
        }
        User::where('status', 'active')->whereHas('role', fn ($q) => $q->whereIn('name', ['admin', 'superadmin']))->each(fn (User $user) => $user->notify(new SystemNotification('stock.low', 'Stok mencapai batas minimum', $stock->item->name.' di '.$stock->warehouse->name.': '.$stock->quantity_available.' '.$stock->item->unit, 'stock', $stock->id)));
    }
}
