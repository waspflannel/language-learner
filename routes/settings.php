<?php

use App\Http\Controllers\Settings\CreditsController;
use App\Http\Controllers\Settings\StudyController;
use App\Http\Controllers\Settings\SyncController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/study');

    Route::get('settings/study', [StudyController::class, 'edit'])->name('study.edit');
    Route::patch('settings/study', [StudyController::class, 'update'])->name('study.update');

    Route::get('settings/credits', [CreditsController::class, 'edit'])->name('credits.edit');
    Route::post('settings/credits', [CreditsController::class, 'store'])->name('credits.store');

    Route::get('settings/sync', [SyncController::class, 'edit'])->name('sync.edit');
    Route::patch('settings/sync', [SyncController::class, 'update'])->name('sync.update');
    Route::post('settings/sync/pull', [SyncController::class, 'pull'])->name('sync.pull');
    Route::post('settings/sync/push', [SyncController::class, 'push'])->name('sync.push');
    Route::post('settings/sync/conflicts/{conflict}', [SyncController::class, 'resolve'])->name('sync.resolve');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});
