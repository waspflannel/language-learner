<?php

use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('decks/{deck}/review', [ReviewController::class, 'show'])->name('review.show');
    Route::post('cards/{card}/review', [ReviewController::class, 'store'])->name('review.store');
});
