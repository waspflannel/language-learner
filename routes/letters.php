<?php

use App\Http\Controllers\LetterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('letters', [LetterController::class, 'index'])->name('letters.index');
    Route::get('letters/quiz', [LetterController::class, 'quiz'])->name('letters.quiz');
    Route::post('letters/reviews/{script_review}', [LetterController::class, 'store'])->name('letters.reviews.store');
});
