<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\SkillController;
use App\Http\Controllers\Api\WorkoutController;
use App\Http\Controllers\Api\WorkoutLogController;
use Illuminate\Support\Facades\Route;

// Toutes ces URL commencent par /api

// 6 essais par minute maximum, contre les attaques par force brute
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');

// Routes qui exigent l'en-tête « Authorization: Bearer <jeton> »
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/programs', [ProgramController::class, 'index']);
    Route::get('/workouts/next', [WorkoutController::class, 'next']);   // avant {workout}, sinon "next" serait pris pour un id
    Route::get('/workouts/{workout}', [WorkoutController::class, 'show']);
    Route::post('/workouts/{workout}/logs', [WorkoutLogController::class, 'store']);   // séance terminée
    Route::get('/history', [WorkoutLogController::class, 'index']);
    Route::get('/history/{workoutLog}', [WorkoutLogController::class, 'show']);
    Route::get('/skills', [SkillController::class, 'index']);
});
