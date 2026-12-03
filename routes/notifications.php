<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'no-cache',
    'auth',
    'active',
])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function () {
        Route::get(
            '/',
            [NotificationController::class, 'index']
        )->name('index');

        Route::patch(
            '/read-all',
            [NotificationController::class, 'markAllAsRead']
        )->name('read-all');

        Route::patch(
            '/{notification}/read',
            [NotificationController::class, 'markAsRead']
        )
            ->whereUuid('notification')
            ->name('read');
    });
