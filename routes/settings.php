<?php

use App\Http\Controllers\Settings\CreditsController;
use App\Http\Controllers\Settings\StudyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/study');

    Route::get('settings/study', [StudyController::class, 'edit'])->name('study.edit');
    Route::patch('settings/study', [StudyController::class, 'update'])->name('study.update');

    Route::get('settings/credits', [CreditsController::class, 'edit'])->name('credits.edit');
    Route::post('settings/credits', [CreditsController::class, 'store'])->name('credits.store');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});
