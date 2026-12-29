<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\QuestionTypeController;
use Illuminate\Support\Facades\Route;

// ログインしていなくても使える API
Route::get('/health', HealthController::class);
Route::get('/question-types', QuestionTypeController::class);
Route::post('/login', [AuthController::class, 'login']);

// ログインが必要な API
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
});
