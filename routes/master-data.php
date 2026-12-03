<?php

use App\Http\Controllers\Admin\MasterData\CategoryController;
use App\Http\Controllers\Admin\MasterData\MasterDataController;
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
    });
