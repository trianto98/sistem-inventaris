<?php

use App\Http\Controllers\Admin\AccountApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'no-cache',
    'auth',
    'active',
    'role:admin,superadmin',
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get(
            '/account-approvals',
            [AccountApprovalController::class, 'index']
        )->name('account-approvals.index');

        Route::patch(
            '/account-approvals/{user}',
            [AccountApprovalController::class, 'update']
        )->name('account-approvals.update');
    });
