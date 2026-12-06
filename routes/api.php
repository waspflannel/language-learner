<?php

use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\CardSectionController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CreditsController;
use App\Http\Controllers\Api\DeckController;
use App\Http\Controllers\Api\LetterController;
use App\Http\Controllers\Api\PassageController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StudyController;
use App\Http\Middleware\ReplayIdempotentRequest;
use Illuminate\Support\Facades\Route;

// /api/v1, for the Android app. Bearer APP_ACCESS_KEY (AuthenticateWithAccessKey) on every route.
// Named api.* so the names never collide with the website's routes.
Route::name('api.')->group(function () {
    Route::apiResource('decks', DeckController::class);

    Route::get('decks/{deck}/cards', [CardController::class, 'index']);
    Route::post('decks/{deck}/cards', [CardController::class, 'store']);
    Route::apiResource('cards', CardController::class)->only(['show', 'update', 'destroy']);

    Route::get('cards/{card}/sections', [CardSectionController::class, 'index']);
    Route::post('cards/{card}/sections', [CardSectionController::class, 'store']);

    Route::get('decks/{deck}/study/next', [StudyController::class, 'next']);
    Route::post('reviews', [StudyController::class, 'review'])->middleware(ReplayIdempotentRequest::class);

    Route::get('letters', [LetterController::class, 'index']);
    Route::get('letters/quiz', [LetterController::class, 'quiz']);
    Route::post('letters/answers', [LetterController::class, 'answer'])->middleware(ReplayIdempotentRequest::class);

    Route::get('passages', [PassageController::class, 'index']);
    Route::post('passages', [PassageController::class, 'store']);
    Route::post('passages/generate', [PassageController::class, 'generate']);
    Route::get('passages/{passage}', [PassageController::class, 'show']);
    Route::delete('passages/{passage}', [PassageController::class, 'destroy']);
    Route::post('passages/{passage}/read', [PassageController::class, 'read']);
    Route::post('passages/{passage}/gloss', [PassageController::class, 'gloss']);
    Route::post('passages/{passage}/words', [PassageController::class, 'addWord']);

    Route::get('credits', [CreditsController::class, 'show']);
    Route::post('credits/spend', [CreditsController::class, 'spend'])->middleware(ReplayIdempotentRequest::class);

    Route::get('chats', [ChatController::class, 'index']);
    Route::post('chats', [ChatController::class, 'store']);
    Route::get('chats/{session}', [ChatController::class, 'show']);
    Route::post('chats/{session}/messages', [ChatController::class, 'message'])->middleware(ReplayIdempotentRequest::class);
    Route::delete('chats/{session}', [ChatController::class, 'destroy']);

    Route::get('settings', [SettingsController::class, 'show']);
    Route::patch('settings', [SettingsController::class, 'update']);
});
