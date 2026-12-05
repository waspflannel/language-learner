<?php

use App\Http\Controllers\Api\StudyController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\VerifySyncApiKey;
use Illuminate\Support\Facades\Route;

// Origin's sync API. Only answers when this install is origin (SYNC_ROLE=origin and SYNC_API_KEY set).
Route::prefix('v1')->middleware(VerifySyncApiKey::class)->group(function () {
    Route::get('sync/status', [SyncController::class, 'status']);
    Route::get('sync/pull', [SyncController::class, 'pull']);
    Route::post('sync/push', [SyncController::class, 'push']);

    Route::get('study/next', [StudyController::class, 'next']);
    Route::post('reviews', [StudyController::class, 'review']);
});
