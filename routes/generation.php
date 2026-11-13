<?php

use App\Http\Controllers\CardSectionController;
use App\Http\Controllers\CardShowController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('cards/{card}', CardShowController::class)->name('cards.show');
    Route::post('cards/{card}/sections', [CardSectionController::class, 'store'])->name('cards.sections.store');
});
