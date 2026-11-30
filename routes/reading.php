<?php

use App\Http\Controllers\PassageController;
use App\Http\Controllers\PassageGenerateController;
use App\Http\Controllers\PassageGlossController;
use App\Http\Controllers\PassageReadController;
use App\Http\Controllers\PassageWordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('reading', [PassageController::class, 'index'])->name('reading.index');
    Route::get('reading/create', [PassageController::class, 'create'])->name('reading.create');
    Route::post('reading', [PassageController::class, 'store'])->name('reading.store');
    Route::post('reading/generate', PassageGenerateController::class)->name('reading.generate');
    Route::get('reading/{passage}', [PassageController::class, 'show'])->name('reading.show');
    Route::delete('reading/{passage}', [PassageController::class, 'destroy'])->name('reading.destroy');
    Route::post('reading/{passage}/gloss', PassageGlossController::class)->name('reading.gloss');
    Route::post('reading/{passage}/read', PassageReadController::class)->name('reading.read');
    Route::post('reading/{passage}/words', [PassageWordController::class, 'store'])->name('reading.words.store');
});
