<?php

use App\Http\Controllers\TransactionController as T;
use Illuminate\Support\Facades\Route;

Route::middleware(['no-cache', 'auth', 'active', 'role:user'])->group(function () {
    Route::get('/loans', [T::class, 'index'])->name('loans.index');
    Route::get('/loans/create', [T::class, 'create'])->name('loans.create');
    Route::post('/loans', [T::class, 'store'])->name('loans.store');
    Route::get('/loans/{loan}', [T::class, 'show'])->name('loans.show');
    Route::patch('/loans/{loan}/cancel', [T::class, 'cancelLoan'])->name('loans.cancel');
    Route::post('/loans/{loan}/returns', [T::class, 'returnStore'])->name('returns.store');
    Route::patch('/returns/{itemReturn}/cancel', [T::class, 'cancelReturn'])->name('returns.cancel');
});
Route::middleware(['no-cache', 'auth', 'active', 'role:admin,superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/transactions', [T::class, 'index'])->name('transactions.index');
    Route::get('/loans/{loan}', [T::class, 'show'])->name('loans.show');
    Route::patch('/loans/{loan}/decision', [T::class, 'decideLoan'])->name('loans.decision');
    Route::patch('/returns/{itemReturn}/decision', [T::class, 'decideReturn'])->name('returns.decision');
});
