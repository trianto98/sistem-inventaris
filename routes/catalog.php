<?php

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['no-cache', 'auth', 'active'])->prefix('catalog')->name('catalog.')->group(function () {
    Route::get('/', [CatalogController::class, 'index'])->name('index');
    Route::get('/{item}', [CatalogController::class, 'show'])->name('show');
    Route::get('/{item}/photo', [CatalogController::class, 'photo'])->name('photo');
});
