<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'no-cache',
    'auth',
    'active',
])
    ->prefix('profile')
    ->name('profile.')
    ->group(function () {
        Route::get(
            '/',
            [ProfileController::class, 'show']
        )->name('show');

        Route::patch(
            '/',
            [ProfileController::class, 'update']
        )
            ->middleware('throttle:5,1')
            ->name('update');

        Route::patch(
            '/password',
            [ProfileController::class, 'updatePassword']
        )
            ->middleware('throttle:5,1')
            ->name('password.update');
    });
