<?php

use App\Http\Controllers\Api\V1\SocialApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [SocialApiController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth.api')->group(function () {
        Route::post('/auth/logout', [SocialApiController::class, 'logout']);
        Route::get('/me', [SocialApiController::class, 'me']);
        Route::get('/feed', [SocialApiController::class, 'feed']);
        Route::get('/explore', [SocialApiController::class, 'explore']);
        Route::get('/readings', [SocialApiController::class, 'readings']);
        Route::post('/readings', [SocialApiController::class, 'storeReading']);
        Route::get('/clubs', [SocialApiController::class, 'clubs']);
        Route::get('/notifications', [SocialApiController::class, 'notifications']);
        Route::post('/notifications/read-all', [SocialApiController::class, 'markAllNotificationsRead']);
        Route::get('/borrow-requests', [SocialApiController::class, 'borrowRequests']);
    });
});
