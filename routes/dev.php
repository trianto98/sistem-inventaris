<?php

use Illuminate\Support\Facades\Route;

if (app()->environment('local')) {
    Route::middleware([
        'no-cache',
        'auth',
        'active',
        'role:superadmin',
    ])
        ->prefix('dev')
        ->name('dev.')
        ->group(function () {
            Route::get('/ui-preview', function () {
                abort_unless(
                    app()->environment('local'),
                    404
                );

                return view('dev.ui-preview');
            })->name('ui-preview');
        });
}
