<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TranslationController;
use App\Http\Controllers\Api\SwaggerController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Test CORS route
Route::get('/test-cors', function () {
    return response()->json(['message' => 'CORS is working!']);
});

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// API Documentation
Route::get('/docs', [SwaggerController::class, 'specification']);

// Public translation endpoints (no authentication required)
Route::prefix('translations')->group(function () {
    Route::get('/export', [TranslationController::class, 'export']);
    Route::get('/{locale}', [TranslationController::class, 'getTranslations'])->where('locale', '[a-z]{2}');
});

// Protected routes
Route::middleware('api.token')->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Translation management routes (all protected)
    Route::prefix('translations')->group(function () {
        Route::get('/', [TranslationController::class, 'search']);
        Route::post('/', [TranslationController::class, 'store']);
        Route::get('/locales', [TranslationController::class, 'locales']);
        Route::get('/tags', [TranslationController::class, 'tags']);
        Route::get('/{translationKey}', [TranslationController::class, 'show'])->where('translationKey', '[0-9]+');
        Route::put('/{translationKey}', [TranslationController::class, 'update'])->where('translationKey', '[0-9]+');
        Route::delete('/{translationKey}', [TranslationController::class, 'destroy'])->where('translationKey', '[0-9]+');
    });
}); 