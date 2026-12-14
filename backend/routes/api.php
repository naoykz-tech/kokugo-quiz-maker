<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\QuestionTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/question-types', QuestionTypeController::class);
