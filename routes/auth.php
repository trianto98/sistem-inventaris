<?php

use App\Http\Controllers\Auth\AccountStatusController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['no-cache', 'guest'])->group(function () {
    Route::get(
        '/login',
        [LoginController::class, 'create']
    )->name('login');

    Route::post(
        '/login',
        [LoginController::class, 'store']
    )->name('login.store');

    Route::get(
        '/register',
        [RegisterController::class, 'create']
    )->name('register');

    Route::post(
        '/register',
        [RegisterController::class, 'store']
    )->middleware('throttle:5,1')
        ->name('register.store');
});

Route::middleware(['no-cache', 'auth'])->group(function () {
    Route::get(
        '/account-status',
        [AccountStatusController::class, 'show']
    )->name('account.status');

    Route::post(
        '/logout',
        [LoginController::class, 'destroy']
    )->name('logout');
});
