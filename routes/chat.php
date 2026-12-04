<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('chat/{chatSession}', [ChatController::class, 'show'])->name('chat.show');
    Route::delete('chat/{chatSession}', [ChatController::class, 'destroy'])->name('chat.destroy');
    Route::post('chat/{chatSession}/scenario', [ChatMessageController::class, 'scenario'])->name('chat.scenario');
    Route::post('chat/{chatSession}/tutor', [ChatMessageController::class, 'tutor'])->name('chat.tutor');
});
