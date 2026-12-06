<?php

use App\Http\Controllers\AccessController;
use App\Http\Middleware\AuthenticateAsSingleUser;
use Illuminate\Support\Facades\Route;

// The key page never signs anyone in; only a browser that passed it reaches the auto-login.
Route::withoutMiddleware([AuthenticateAsSingleUser::class])->group(function () {
    Route::get('access', [AccessController::class, 'show'])->name('access.show');
    Route::post('access', [AccessController::class, 'store'])->middleware('throttle:10,1,access')->name('access.store');
});

Route::delete('access', [AccessController::class, 'destroy'])->middleware('auth')->name('access.destroy');
