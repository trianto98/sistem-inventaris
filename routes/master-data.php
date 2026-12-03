<?php

use App\Http\Controllers\Admin\MasterData\CategoryController;
use App\Http\Controllers\Admin\MasterData\ItemController;
use App\Http\Controllers\Admin\MasterData\MasterDataController;
use App\Http\Controllers\Admin\MasterData\StockController;
use App\Http\Controllers\Admin\MasterData\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'no-cache',
    'auth',
    'active',
    'role:admin,superadmin',
])
    ->prefix('admin/master-data')
    ->name('admin.master-data.')
    ->group(function () {
        Route::get('/', [
            MasterDataController::class,
            'index',
        ])->name('index');

        Route::resource(
            'categories',
            CategoryController::class
        );
        Route::get('items/{item}/photo', [ItemController::class, 'photo'])->name('items.photo');
        Route::resource('warehouses', WarehouseController::class);
        Route::resource('items', ItemController::class);
        Route::resource('stocks', StockController::class)->only(['index', 'create', 'store', 'show', 'update']);
        Route::post('stocks/{stock}/mutate', [StockController::class, 'mutate'])->name('stocks.mutate');
        Route::get('stock-movements', [StockController::class, 'history'])->name('stock-movements.index');
    });
