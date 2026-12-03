<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::middleware([
    'no-cache',
    'auth',
    'active',
])->group(function () {
    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/notifications.php';
require __DIR__.'/profile.php';
require __DIR__.'/dev.php';
require __DIR__.'/master-data.php';

require __DIR__.'/catalog.php';
require __DIR__.'/transactions.php';
require __DIR__.'/reports.php';
