<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SystemManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['no-cache', 'auth', 'active', 'role:admin,superadmin'])->prefix('admin/reports')->name('admin.reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/export', [ReportController::class, 'export'])->middleware('throttle:10,1')->name('export');
});
Route::middleware(['no-cache', 'auth', 'active', 'role:superadmin'])->prefix('admin/system')->name('admin.system.')->group(function () {
    Route::get('/', [SystemManagementController::class, 'index'])->name('index');
    Route::post('/admins', [SystemManagementController::class, 'store'])->middleware('throttle:5,1')->name('admins.store');
    Route::patch('/admins/{user}', [SystemManagementController::class, 'update'])->middleware('throttle:10,1')->name('admins.update');
    Route::get('/logs', [SystemManagementController::class, 'logs'])->name('logs');
});
