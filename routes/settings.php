<?php

use App\Http\Controllers\Settings\StudyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/study');

    Route::get('settings/study', [StudyController::class, 'edit'])->name('study.edit');
    Route::patch('settings/study', [StudyController::class, 'update'])->name('study.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});
