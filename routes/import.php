<?php

use App\Http\Controllers\CsvImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('decks/{deck}/import', [CsvImportController::class, 'create'])->name('import.create');
    Route::post('decks/{deck}/import/preview', [CsvImportController::class, 'preview'])->name('import.preview');
    Route::post('decks/{deck}/import', [CsvImportController::class, 'store'])->name('import.store');
});
