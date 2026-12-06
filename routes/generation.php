<?php

use App\Http\Controllers\CardGuideController;
use App\Http\Controllers\CardShowController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('cards/{card}', CardShowController::class)->name('cards.show');
    Route::post('cards/{card}/guide', [CardGuideController::class, 'store'])->name('cards.guide.store');
});
