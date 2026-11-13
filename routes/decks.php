<?php

use App\Http\Controllers\CardController;
use App\Http\Controllers\DeckController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::resource('decks', DeckController::class);

    Route::get('decks/{deck}/cards/create', [CardController::class, 'create'])->name('cards.create');
    Route::post('decks/{deck}/cards', [CardController::class, 'store'])->name('cards.store');
    Route::get('cards/{card}/edit', [CardController::class, 'edit'])->name('cards.edit');
    Route::put('cards/{card}', [CardController::class, 'update'])->name('cards.update');
    Route::delete('cards/{card}', [CardController::class, 'destroy'])->name('cards.destroy');
});
