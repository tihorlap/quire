<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ShareController;
use Illuminate\Support\Facades\Route;

// The API uses the normal web session, so there are no tokens to keep in the browser.
Route::prefix('api')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('people', [AuthController::class, 'people']);
        Route::apiResource('documents', DocumentController::class)->except('update');
        Route::patch('documents/{document}', [DocumentController::class, 'update']);
        Route::post('documents/{document}/shares', [ShareController::class, 'store']);
        Route::delete('documents/{document}/shares/{user}', [ShareController::class, 'destroy']);
    });
});

// Every other address opens the Vue app.
Route::view('/{any?}', 'app')->where('any', '^(?!api/).*$');
