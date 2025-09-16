<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DatasetController;
use App\Http\Controllers\Api\ModelController;
use App\Http\Controllers\Api\PredictionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authentication routes (public)
Route::prefix('auth')->group(function () {
    // Rate limited auth routes
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    // Protected auth routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::middleware('throttle:10,1')->post('/refresh', [AuthController::class, 'refresh']);
        Route::post('/revoke-all', [AuthController::class, 'revokeAll']);
    });
});

// Public API routes (no authentication required)
Route::prefix('public')->group(function () {
    Route::post('/predict', [PredictionController::class, 'publicPredict']);
});

// Protected API routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Dataset Management Routes
    Route::apiResource('datasets', DatasetController::class);
    Route::get('datasets/{dataset}/preview', [DatasetController::class, 'preview']);

    // Model Management Routes
    Route::apiResource('models', ModelController::class);
    Route::put('models/{model}/activate', [ModelController::class, 'activate']);
    Route::get('models/{model}/performance', [ModelController::class, 'performance']);

    // Prediction Management Routes
    Route::apiResource('predictions', PredictionController::class)->only(['index', 'show', 'store']);
    Route::post('predictions/batch', [PredictionController::class, 'batchPredict']);
});
